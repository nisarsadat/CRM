<?php

namespace App\Http\Controllers;

use App\Http\Requests\InvoiceRequest;
use App\Models\Invoice;
use App\Services\InvoiceService;
use App\Support\Money;
use App\Support\Pages;
use App\Support\SettingsStore;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Invoice::class);
        $invoices = Invoice::query()
            ->with('customer')
            ->when($request->input('status'), function ($query, $status) {
                return match ($status) {
                    'outstanding' => $query->open()->where('balance', '>', 0),
                    'unpaid' => $query->open()->where('paid_amount', '<=', 0)->where('balance', '>', 0),
                    'partial' => $query->open()->where('paid_amount', '>', 0)->where('balance', '>', 0),
                    default => $query->paymentState($status),
                };
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.addcslashes($request->string('q')->toString(), '%_\\').'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('invoice_number', 'like', $term)
                        ->orWhere('bill_to_name', 'like', $term)
                        ->orWhere('bill_to_company', 'like', $term);
                });
            })
            ->latest('invoice_date')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Invoices/Index', [
            'filters' => $request->only(['q', 'status']),
            'invoices' => Pages::map($invoices, fn (Invoice $invoice) => $this->card($invoice)),
        ]);
    }

    public function options(Request $request)
    {
        $this->authorize('viewAny', Invoice::class);
        $term = $request->string('q')->toString();

        return Invoice::query()
            ->open()
            ->where('balance', '>', 0)
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(function ($inner) use ($like) {
                    $inner->where('invoice_number', 'like', $like)
                        ->orWhere('bill_to_name', 'like', $like)
                        ->orWhere('bill_to_company', 'like', $like);
                });
            })
            ->latest('invoice_date')
            ->limit(20)
            ->get()
            ->map(fn (Invoice $invoice) => [
                'id' => $invoice->id,
                'label' => $invoice->invoice_number.' · '.($invoice->bill_to_company ?: $invoice->bill_to_name),
                'balance' => (string) $invoice->balance,
                'status' => $invoice->calculatedStatus(),
            ]);
    }

    public function create()
    {
        $this->authorize('create', Invoice::class);

        return Inertia::render('Invoices/Form', ['invoice' => null]);
    }

    public function store(InvoiceRequest $request, InvoiceService $service)
    {
        $invoice = $service->createManual($request->validated(), $request->user());

        return redirect()->route('invoices.show', $invoice)->with('success', __('invoices.saved'));
    }

    public function show(Invoice $invoice)
    {
        $this->authorize('view', $invoice);

        return Inertia::render('Invoices/Show', [
            'invoice' => $this->detail($invoice),
        ]);
    }

    public function edit(Invoice $invoice)
    {
        $this->authorize('update', $invoice);

        return Inertia::render('Invoices/Form', ['invoice' => $this->detail($invoice)]);
    }

    public function update(InvoiceRequest $request, Invoice $invoice, InvoiceService $service)
    {
        $this->authorize('update', $invoice);
        $service->updateDraft($invoice, $request->validated(), $request->user());

        return redirect()->route('invoices.show', $invoice)->with('success', __('invoices.saved'));
    }

    public function issue(Invoice $invoice, InvoiceService $service)
    {
        $this->authorize('issue', $invoice);
        $service->issue($invoice, request()->user());

        return back()->with('success', __('invoices.issued'));
    }

    public function cancel(Request $request, Invoice $invoice, InvoiceService $service)
    {
        $this->authorize('cancel', $invoice);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $service->cancel($invoice, $data['reason'], $request->user());

        return back()->with('success', __('invoices.cancelled'));
    }

    public function credit(Request $request, Invoice $invoice, InvoiceService $service)
    {
        $this->authorize('credit', $invoice);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $service->credit($invoice, $data['amount'], $data['reason'], $request->user());

        return back()->with('success', __('invoices.credited'));
    }

    public function schedule(Request $request, Invoice $invoice, InvoiceService $service)
    {
        abort_unless($request->user()->hasPermission('installments.manage'), 403);
        $data = $request->validate([
            'count' => ['required', 'integer', 'min:2', 'max:36'],
            'first_due' => ['required', 'date'],
            'frequency' => ['required', 'in:weekly,monthly'],
        ]);
        $service->schedule($invoice, $data['count'], \Illuminate\Support\Carbon::parse($data['first_due']), $data['frequency']);

        return back()->with('success', __('invoices.scheduled'));
    }

    public function print(Invoice $invoice)
    {
        $this->authorize('view', $invoice);

        return view('pdf.invoice', $this->document($invoice) + ['autoprint' => false]);
    }

    public function pdf(Invoice $invoice)
    {
        $this->authorize('view', $invoice);
        $pdf = Pdf::loadView('pdf.invoice', $this->document($invoice) + ['autoprint' => false])->setPaper('a4');

        return $pdf->download($invoice->invoice_number.'.pdf');
    }

    public function card(Invoice $invoice): array
    {
        $invoice->loadMissing('customer');

        return [
            'id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'customer_id' => $invoice->customer_id,
            'customer' => $invoice->bill_to_company ?: $invoice->bill_to_name,
            'invoice_date' => $invoice->invoice_date?->toDateString(),
            'due_date' => $invoice->due_date?->toDateString(),
            'total' => (string) $invoice->total,
            'paid_amount' => (string) $invoice->paid_amount,
            'balance' => (string) $invoice->balance,
            'status' => $invoice->calculatedStatus(),
            'subscription_id' => $invoice->subscription_id,
        ];
    }

    public function detail(Invoice $invoice): array
    {
        $invoice->load(['items.plan', 'adjustments.creator', 'installments', 'payments.method', 'payments.receiver']);

        return [
            ...$this->card($invoice),
            'discount' => (string) $invoice->discount,
            'subtotal' => (string) $invoice->subtotal,
            'adjustment_total' => (string) $invoice->adjustment_total,
            'notes' => $invoice->notes,
            'terms' => $invoice->terms,
            'editable' => $invoice->isEditable(),
            'items' => $invoice->items->map(fn ($item) => [
                'id' => $item->id,
                'description' => $item->displayDescription(),
                'raw_description' => $item->description,
                'quantity' => (string) $item->quantity,
                'unit_price' => (string) $item->unit_price,
                'line_discount' => (string) $item->line_discount,
                'line_total' => (string) $item->line_total,
                'period_start' => $item->period_start?->toDateString(),
                'period_end' => $item->period_end?->toDateString(),
            ])->all(),
            'installments' => $invoice->installments->map(fn ($row) => [
                'id' => $row->id,
                'sequence' => $row->sequence,
                'due_date' => $row->due_date->toDateString(),
                'amount' => (string) $row->amount,
                'paid_amount' => (string) $row->paid_amount,
                'remaining' => $row->remaining(),
                'status' => $row->calculatedStatus(),
            ])->all(),
            'payments' => $invoice->payments->map(fn ($payment) => [
                'id' => $payment->id,
                'receipt_number' => $payment->receipt_number,
                'amount' => (string) $payment->amount,
                'status' => $payment->status,
                'payment_date' => $payment->payment_date->toDateString(),
                'method' => $payment->method?->name,
            ])->all(),
            'adjustments' => $invoice->adjustments->map(fn ($adjustment) => [
                'id' => $adjustment->id,
                'amount' => (string) $adjustment->amount,
                'reason' => $adjustment->reason,
                'creator' => $adjustment->creator?->name,
                'created_at' => $adjustment->created_at?->toDateString(),
            ])->all(),
        ];
    }

    private function document(Invoice $invoice): array
    {
        $invoice->loadMissing(['items.plan', 'installments']);
        $logo = SettingsStore::get('company_logo');
        $signature = SettingsStore::get('signature_path');

        return [
            'invoice' => $invoice,
            'items' => $invoice->items,
            'company' => [
                'name' => SettingsStore::get('company_name', config('app.name')),
                'email' => SettingsStore::get('company_email'),
                'phone' => SettingsStore::get('company_phone'),
                'address' => SettingsStore::get('company_address'),
                'logo' => $this->absolute($logo),
                'signatory' => SettingsStore::get('signatory_name'),
                'signature' => $this->absolute($signature),
            ],
            'money' => fn (mixed $amount) => Money::format($amount),
        ];
    }

    private function absolute(?string $path): ?string
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        return Storage::disk('local')->path($path);
    }
}

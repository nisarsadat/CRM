<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentRequest;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Services\PaymentService;
use App\Support\Money;
use App\Support\Pages;
use App\Support\SettingsStore;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Payment::class);
        $payments = Payment::query()
            ->with(['customer', 'method', 'invoice'])
            ->when($request->input('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->input('method'), fn ($query, $method) => $query->where('payment_method_id', $method))
            ->when($request->date('date_from'), fn ($query, $date) => $query->whereDate('payment_date', '>=', $date->toDateString()))
            ->when($request->date('date_to'), fn ($query, $date) => $query->whereDate('payment_date', '<=', $date->toDateString()))
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.addcslashes($request->string('q')->toString(), '%_\\').'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('receipt_number', 'like', $term)
                        ->orWhere('reference_number', 'like', $term)
                        ->orWhereHas('customer', fn ($customers) => $customers->search($request->string('q')->toString()));
                });
            })
            ->latest('payment_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Payments/Index', [
            'filters' => $request->only(['q', 'status', 'method', 'date_from', 'date_to']),
            'methods' => PaymentMethod::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'code']),
            'payments' => Pages::map($payments, fn (Payment $payment) => $this->card($payment)),
        ]);
    }

    public function create(Request $request)
    {
        $this->authorize('create', Payment::class);

        $invoice = null;
        if ($request->integer('invoice_id')) {
            $found = \App\Models\Invoice::query()->find($request->integer('invoice_id'));
            if ($found) {
                $invoice = [
                    'id' => $found->id,
                    'label' => $found->invoice_number.' · '.($found->bill_to_company ?: $found->bill_to_name),
                    'balance' => (string) $found->balance,
                    'status' => $found->calculatedStatus(),
                ];
            }
        }

        return Inertia::render('Payments/Form', [
            'methods' => PaymentMethod::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
            'invoice' => $invoice,
        ]);
    }

    public function store(PaymentRequest $request, PaymentService $service)
    {
        $payment = $service->record($request->validated(), $request->user());

        return redirect()->route('payments.show', $payment)->with('success', __('payments.saved'));
    }

    public function show(Payment $payment)
    {
        $this->authorize('view', $payment);

        return Inertia::render('Payments/Show', [
            'payment' => $this->card($payment->load(['customer', 'invoice', 'method', 'receiver'])),
        ]);
    }

    public function void(Request $request, Payment $payment, PaymentService $service)
    {
        $this->authorize('void', $payment);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $service->void($payment, $data['reason'], $request->user());

        return back()->with('success', __('payments.voided'));
    }

    public function print(Payment $payment)
    {
        $this->authorize('view', $payment);

        return view('pdf.receipt', $this->document($payment));
    }

    public function pdf(Payment $payment)
    {
        $this->authorize('view', $payment);

        return Pdf::loadView('pdf.receipt', $this->document($payment))->setPaper('a4')->download($payment->receipt_number.'.pdf');
    }

    public function card(Payment $payment): array
    {
        $payment->loadMissing(['customer', 'method', 'invoice', 'receiver']);

        return [
            'id' => $payment->id,
            'receipt_number' => $payment->receipt_number,
            'customer_id' => $payment->customer_id,
            'customer' => $payment->customer?->displayName(),
            'invoice_id' => $payment->invoice_id,
            'invoice_number' => $payment->invoice?->invoice_number,
            'method' => $payment->method?->name,
            'payment_method_id' => $payment->payment_method_id,
            'payment_date' => $payment->payment_date?->toDateString(),
            'amount' => (string) $payment->amount,
            'reference_number' => $payment->reference_number,
            'notes' => $payment->notes,
            'status' => $payment->status,
            'receiver' => $payment->receiver?->name,
            'void_reason' => $payment->void_reason,
        ];
    }

    private function document(Payment $payment): array
    {
        $payment->loadMissing(['customer', 'invoice', 'method', 'receiver']);
        $logo = SettingsStore::get('company_logo');

        return [
            'payment' => $payment,
            'money' => fn (mixed $amount) => Money::format($amount),
            'company' => [
                'name' => SettingsStore::get('company_name', config('app.name')),
                'email' => SettingsStore::get('company_email'),
                'phone' => SettingsStore::get('company_phone'),
                'address' => SettingsStore::get('company_address'),
                'logo' => $logo && Storage::disk('local')->exists($logo) ? Storage::disk('local')->path($logo) : null,
            ],
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\InstallmentSchedule;
use App\Support\Pages;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class InstallmentController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasPermission('installments.view'), 403);
        $today = Carbon::today()->toDateString();
        $query = InstallmentSchedule::query()->with('invoice.customer');

        $query = match ($request->input('status')) {
            'paid' => $query->whereColumn('paid_amount', '>=', 'amount'),
            'overdue' => $query->whereColumn('paid_amount', '<', 'amount')->whereDate('due_date', '<', $today),
            'upcoming' => $query->whereColumn('paid_amount', '<', 'amount')->whereDate('due_date', '>=', $today)->whereDate('due_date', '<=', Carbon::today()->addDays(14)->toDateString())->whereHas('invoice', fn ($invoices) => $invoices->open()),
            'partial' => $query->where('paid_amount', '>', 0)->whereColumn('paid_amount', '<', 'amount'),
            default => $query,
        };

        if ($request->filled('q')) {
            $query->whereHas('invoice', function ($invoices) use ($request) {
                $term = '%'.addcslashes($request->string('q')->toString(), '%_\\').'%';
                $invoices->where('invoice_number', 'like', $term)
                    ->orWhere('bill_to_name', 'like', $term);
            });
        }

        $rows = $query->orderBy('due_date')->paginate(20)->withQueryString();

        return Inertia::render('Installments/Index', [
            'filters' => $request->only(['q', 'status']),
            'installments' => Pages::map($rows, fn (InstallmentSchedule $row) => [
                'id' => $row->id,
                'invoice_id' => $row->invoice_id,
                'invoice_number' => $row->invoice->invoice_number,
                'customer' => $row->invoice->customer->displayName(),
                'sequence' => $row->sequence,
                'due_date' => $row->due_date->toDateString(),
                'amount' => (string) $row->amount,
                'paid_amount' => (string) $row->paid_amount,
                'remaining' => $row->remaining(),
                'status' => $row->calculatedStatus(),
            ]),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $term = trim($request->string('q')->toString());
        $empty = ['customers' => [], 'invoices' => [], 'payments' => []];

        if (mb_strlen($term) < 2) {
            return $empty;
        }

        $user = $request->user();

        if ($user->hasPermission('customers.view')) {
            $empty['customers'] = Customer::query()->search($term)->limit(6)->get()->map(fn (Customer $customer) => [
                'id' => $customer->id,
                'label' => $customer->customer_code.' · '.$customer->displayName(),
                'href' => route('customers.show', $customer),
            ])->all();
        }

        if ($user->hasPermission('invoices.view')) {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $empty['invoices'] = Invoice::query()
                ->where('invoice_number', 'like', $like)
                ->orWhere('bill_to_name', 'like', $like)
                ->limit(6)
                ->get()
                ->map(fn (Invoice $invoice) => [
                    'id' => $invoice->id,
                    'label' => $invoice->invoice_number.' · '.($invoice->bill_to_company ?: $invoice->bill_to_name),
                    'href' => route('invoices.show', $invoice),
                ])->all();
        }

        if ($user->hasPermission('payments.view')) {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $empty['payments'] = Payment::query()
                ->where('receipt_number', 'like', $like)
                ->orWhere('reference_number', 'like', $like)
                ->limit(6)
                ->get()
                ->map(fn (Payment $payment) => [
                    'id' => $payment->id,
                    'label' => $payment->receipt_number,
                    'href' => route('payments.show', $payment),
                ])->all();
        }

        return $empty;
    }
}

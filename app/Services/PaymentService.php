<?php

namespace App\Services;

use App\Models\InstallmentSchedule;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(private SequenceService $sequences) {}

    public function record(array $data, User $actor): Payment
    {
        return DB::transaction(function () use ($data, $actor) {
            $key = trim((string) ($data['idempotency_key'] ?? ''));

            if ($key !== '') {
                $existing = Payment::query()->where('idempotency_key', $key)->first();

                if ($existing) {
                    return $existing;
                }
            }

            $invoice = Invoice::query()->lockForUpdate()->findOrFail($data['invoice_id']);

            if ($invoice->isDraft() || $invoice->isCancelled()) {
                throw ValidationException::withMessages([
                    'invoice_id' => __('payments.invoice_not_payable'),
                ]);
            }

            $amount = Money::normalize($data['amount']);

            if (! Money::isPositive($amount)) {
                throw ValidationException::withMessages([
                    'amount' => __('payments.amount_invalid'),
                ]);
            }

            if (Money::cmp($amount, $invoice->balance) > 0) {
                throw ValidationException::withMessages([
                    'amount' => __('payments.exceeds_balance'),
                ]);
            }

            $reference = trim((string) ($data['reference_number'] ?? ''));
            $reference = $reference === '' ? null : $reference;

            if ($reference) {
                $duplicate = Payment::query()
                    ->where('invoice_id', $invoice->id)
                    ->where('reference_number', $reference)
                    ->where('status', 'completed')
                    ->lockForUpdate()
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'reference_number' => __('payments.duplicate_reference'),
                    ]);
                }
            }

            $method = PaymentMethod::query()->where('is_active', true)->findOrFail($data['payment_method_id']);

            $payment = Payment::query()->create([
                'receipt_number' => $this->sequences->next('receipt'),
                'customer_id' => $invoice->customer_id,
                'invoice_id' => $invoice->id,
                'payment_method_id' => $method->id,
                'payment_date' => $data['payment_date'],
                'amount' => $amount,
                'reference_number' => $reference,
                'notes' => $data['notes'] ?? null,
                'status' => 'completed',
                'idempotency_key' => $key !== '' ? $key : null,
                'received_by' => $actor->id,
            ]);

            PaymentAllocation::query()->create([
                'payment_id' => $payment->id,
                'invoice_id' => $invoice->id,
                'amount' => $amount,
            ]);

            $this->redistribute($invoice);

            ActivityLogger::log('payment.recorded', __('activity.payment_recorded', [
                'number' => $payment->receipt_number,
                'amount' => Money::format($amount),
            ]), $payment);

            return $payment->fresh(['invoice', 'method', 'customer', 'receiver']);
        });
    }

    public function void(Payment $payment, string $reason, User $actor): Payment
    {
        return DB::transaction(function () use ($payment, $reason, $actor) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->isVoided()) {
                throw ValidationException::withMessages([
                    'payment' => __('payments.already_voided'),
                ]);
            }

            $note = trim((string) $payment->notes);
            if ($payment->reference_number) {
                $note = trim($note."\n".'Reference: '.$payment->reference_number);
            }

            $payment->forceFill([
                'status' => 'voided',
                'voided_at' => now(),
                'void_reason' => $reason,
                'voided_by' => $actor->id,
                'reference_number' => null,
                'notes' => $note !== '' ? $note : null,
            ])->save();

            $invoice = Invoice::query()->lockForUpdate()->findOrFail($payment->invoice_id);
            $this->redistribute($invoice);

            ActivityLogger::log('payment.voided', __('activity.payment_voided', [
                'number' => $payment->receipt_number,
            ]), $payment);

            return $payment->fresh(['invoice', 'method']);
        });
    }

    public function redistribute(Invoice $invoice): void
    {
        $paid = Money::sum(
            $invoice->payments()->where('status', 'completed')->pluck('amount')
        );

        if (Money::cmp($paid, $invoice->total) > 0) {
            throw ValidationException::withMessages([
                'amount' => __('payments.exceeds_balance'),
            ]);
        }

        $invoice->paid_amount = $paid;
        $invoice->balance = Money::sub($invoice->total, $paid);
        $invoice->status = $invoice->calculatedStatus();
        $invoice->save();

        $remaining = $paid;

        /** @var InstallmentSchedule $row */
        foreach ($invoice->installments()->orderBy('sequence')->lockForUpdate()->get() as $row) {
            $apply = Money::min($remaining, $row->amount);
            $row->paid_amount = $apply;
            $row->status = $row->calculatedStatus();
            $row->save();
            $remaining = Money::sub($remaining, $apply);
        }
    }
}

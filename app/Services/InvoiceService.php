<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\InstallmentSchedule;
use App\Models\Invoice;
use App\Models\InvoiceAdjustment;
use App\Models\InvoiceItem;
use App\Models\Subscription;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Money;
use App\Support\SettingsStore;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    public function __construct(private SequenceService $sequences) {}

    public function createFromSubscription(Subscription $subscription, User $actor, array $options = []): Invoice
    {
        return DB::transaction(function () use ($subscription, $actor, $options) {
            $subscription = Subscription::query()->lockForUpdate()->findOrFail($subscription->id);
            $this->assertNoOpenInvoice($subscription->id);

            $subscription->loadMissing('plan', 'customer');
            $customer = $subscription->customer;
            $asDraft = (bool) ($options['as_draft'] ?? false);
            $invoiceDate = Carbon::today();
            $dueDate = $invoiceDate->copy()->addDays((int) SettingsStore::get('invoice_due_days', 7));

            $invoice = $this->makeInvoice($customer, [
                'subscription_id' => $subscription->id,
                'invoice_date' => $invoiceDate->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'discount' => Money::normalize($subscription->discount),
                'notes' => $options['notes'] ?? null,
                'locale' => $actor->locale ?: app()->getLocale(),
            ], $actor, $asDraft);

            $description = $this->subscriptionLine($subscription, $actor->locale ?: app()->getLocale());

            InvoiceItem::query()->create([
                'invoice_id' => $invoice->id,
                'description' => $description,
                'description_locked' => false,
                'quantity' => '1.00',
                'unit_price' => $subscription->price,
                'line_discount' => '0.00',
                'line_total' => $subscription->price,
                'plan_id' => $subscription->plan_id,
                'billing_cycle' => $subscription->billing_cycle,
                'period_start' => $subscription->start_date->toDateString(),
                'period_end' => $subscription->end_date->toDateString(),
                'sort_order' => 0,
            ]);

            $invoice = $this->recalculate($invoice);

            ActivityLogger::log('invoice.created', __('activity.invoice_created', [
                'number' => $invoice->invoice_number,
            ]), $invoice);

            return $invoice;
        });
    }

    public function createManual(array $data, User $actor): Invoice
    {
        return DB::transaction(function () use ($data, $actor) {
            $customer = Customer::query()->lockForUpdate()->findOrFail($data['customer_id']);

            if ($customer->archived_at) {
                throw ValidationException::withMessages([
                    'customer_id' => __('invoices.customer_archived'),
                ]);
            }

            $asDraft = ($data['action'] ?? 'issue') === 'draft';
            $invoice = $this->makeInvoice($customer, $data, $actor, $asDraft);
            $this->replaceItems($invoice, $data['items']);

            if (! empty($data['installments_count'])) {
                $this->schedule(
                    $invoice,
                    (int) $data['installments_count'],
                    Carbon::parse($data['installment_first_due']),
                    $data['installment_frequency'],
                );
            }

            ActivityLogger::log('invoice.created', __('activity.invoice_created', [
                'number' => $invoice->invoice_number,
            ]), $invoice);

            return $this->recalculate($invoice);
        });
    }

    public function updateDraft(Invoice $invoice, array $data, User $actor): Invoice
    {
        return DB::transaction(function () use ($invoice, $data, $actor) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $this->assertDraft($invoice);

            $customer = Customer::query()->findOrFail($data['customer_id']);
            $invoice->fill([
                'customer_id' => $customer->id,
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'],
                'discount' => Money::normalize($data['discount'] ?? '0'),
                'notes' => $data['notes'] ?? null,
                'updated_by' => $actor->id,
            ]);
            $this->snapshotCustomer($invoice, $customer);
            $invoice->save();

            $invoice->items()->delete();
            $invoice->installments()->delete();
            $this->replaceItems($invoice, $data['items']);

            if (! empty($data['installments_count'])) {
                $this->schedule(
                    $invoice,
                    (int) $data['installments_count'],
                    Carbon::parse($data['installment_first_due']),
                    $data['installment_frequency'],
                );
            }

            ActivityLogger::log('invoice.updated', __('activity.invoice_updated', [
                'number' => $invoice->invoice_number,
            ]), $invoice);

            return $this->recalculate($invoice);
        });
    }

    public function issue(Invoice $invoice, User $actor): Invoice
    {
        return DB::transaction(function () use ($invoice, $actor) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $this->assertDraft($invoice);
            $invoice->load('items');

            if ($invoice->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => __('invoices.items_required'),
                ]);
            }

            $invoice->forceFill([
                'issued_at' => now(),
                'issued_by' => $actor->id,
                'terms' => $invoice->terms ?: (string) SettingsStore::get('invoice_terms', ''),
                'updated_by' => $actor->id,
            ])->save();

            $invoice = $this->recalculate($invoice);

            ActivityLogger::log('invoice.issued', __('activity.invoice_issued', [
                'number' => $invoice->invoice_number,
            ]), $invoice);

            return $invoice;
        });
    }

    public function cancel(Invoice $invoice, string $reason, User $actor): Invoice
    {
        return DB::transaction(function () use ($invoice, $reason, $actor) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->isCancelled()) {
                throw ValidationException::withMessages([
                    'invoice' => __('invoices.already_cancelled'),
                ]);
            }

            if (Money::cmp($invoice->paid_amount, '0') === 1) {
                throw ValidationException::withMessages([
                    'invoice' => __('invoices.cancel_has_payments'),
                ]);
            }

            $invoice->forceFill([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
                'cancelled_by' => $actor->id,
                'balance' => '0.00',
                'updated_by' => $actor->id,
            ])->save();

            ActivityLogger::log('invoice.cancelled', __('activity.invoice_cancelled', [
                'number' => $invoice->invoice_number,
            ]), $invoice);

            return $invoice;
        });
    }

    public function credit(Invoice $invoice, string $amount, string $reason, User $actor): Invoice
    {
        return DB::transaction(function () use ($invoice, $amount, $reason, $actor) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->isDraft() || $invoice->isCancelled()) {
                throw ValidationException::withMessages([
                    'invoice' => __('invoices.credit_not_allowed'),
                ]);
            }

            $amount = Money::normalize($amount);

            if (! Money::isPositive($amount) || Money::cmp($amount, $invoice->balance) > 0) {
                throw ValidationException::withMessages([
                    'amount' => __('invoices.credit_invalid'),
                ]);
            }

            $left = $amount;

            foreach ($invoice->installments()->orderByDesc('sequence')->lockForUpdate()->get() as $row) {
                if (! Money::isPositive($left)) {
                    break;
                }

                $room = $row->remaining();
                $cut = Money::min($left, $room);

                if (! Money::isPositive($cut)) {
                    continue;
                }

                $row->amount = Money::sub($row->amount, $cut);
                $row->status = $row->calculatedStatus();
                $row->save();
                $left = Money::sub($left, $cut);
            }

            if (Money::isPositive($left) && $invoice->installments()->exists()) {
                throw ValidationException::withMessages([
                    'amount' => __('invoices.credit_exceeds_installments'),
                ]);
            }

            InvoiceAdjustment::query()->create([
                'invoice_id' => $invoice->id,
                'type' => 'credit',
                'amount' => $amount,
                'reason' => $reason,
                'created_by' => $actor->id,
            ]);

            $invoice->adjustment_total = Money::add($invoice->adjustment_total, $amount);
            $invoice->total = Money::sub($invoice->total, $amount);
            $invoice->balance = Money::sub($invoice->total, $invoice->paid_amount);
            $invoice->status = $invoice->calculatedStatus();
            $invoice->updated_by = $actor->id;
            $invoice->save();

            ActivityLogger::log('invoice.credited', __('activity.invoice_credited', [
                'number' => $invoice->invoice_number,
                'amount' => Money::format($amount),
            ]), $invoice);

            return $invoice->fresh(['items', 'adjustments', 'installments']);
        });
    }

    public function schedule(Invoice $invoice, int $count, Carbon $firstDue, string $frequency): Invoice
    {
        return DB::transaction(function () use ($invoice, $count, $firstDue, $frequency) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->isCancelled() || Money::cmp($invoice->paid_amount, '0') === 1) {
                throw ValidationException::withMessages([
                    'installments' => __('invoices.schedule_locked'),
                ]);
            }

            if ($count < 2 || $count > 36) {
                throw ValidationException::withMessages([
                    'installments_count' => __('invoices.schedule_count'),
                ]);
            }

            $invoice->installments()->delete();
            $amounts = $this->split($invoice->total, $count);
            $due = $firstDue->copy()->startOfDay();

            foreach ($amounts as $index => $amount) {
                $row = new InstallmentSchedule([
                    'invoice_id' => $invoice->id,
                    'sequence' => $index + 1,
                    'due_date' => $due->toDateString(),
                    'amount' => $amount,
                    'paid_amount' => '0.00',
                ]);
                $row->status = $row->calculatedStatus();
                $row->save();
                $due = $frequency === 'weekly' ? $due->addWeek() : $due->copy()->addMonthNoOverflow();
            }

            ActivityLogger::log('invoice.scheduled', __('activity.invoice_scheduled', [
                'number' => $invoice->invoice_number,
            ]), $invoice);

            return $invoice->fresh('installments');
        });
    }

    public function recalculate(Invoice $invoice): Invoice
    {
        $invoice->load('items');
        $subtotal = Money::sum($invoice->items->pluck('line_total'));
        $discount = Money::normalize($invoice->discount);
        $adjustment = Money::normalize($invoice->adjustment_total);

        if (Money::cmp($discount, $subtotal) > 0) {
            throw ValidationException::withMessages([
                'discount' => __('invoices.discount_invalid'),
            ]);
        }

        $total = Money::sub(Money::sub($subtotal, $discount), $adjustment);

        if (Money::cmp($total, '0') < 0) {
            throw ValidationException::withMessages([
                'discount' => __('invoices.discount_invalid'),
            ]);
        }

        $balance = Money::sub($total, $invoice->paid_amount);

        $invoice->forceFill([
            'subtotal' => $subtotal,
            'total' => $total,
            'balance' => $invoice->cancelled_at ? '0.00' : $balance,
        ])->save();

        $invoice->syncStoredStatus();

        return $invoice->fresh(['items', 'customer', 'installments', 'payments.method', 'adjustments']);
    }

    private function makeInvoice(Customer $customer, array $data, User $actor, bool $asDraft): Invoice
    {
        $invoice = new Invoice([
            'invoice_number' => $this->sequences->next('invoice'),
            'customer_id' => $customer->id,
            'subscription_id' => $data['subscription_id'] ?? null,
            'status' => 'draft',
            'invoice_date' => $data['invoice_date'],
            'due_date' => $data['due_date'],
            'currency' => 'USD',
            'subtotal' => '0.00',
            'discount' => Money::normalize($data['discount'] ?? '0'),
            'adjustment_total' => '0.00',
            'total' => '0.00',
            'paid_amount' => '0.00',
            'balance' => '0.00',
            'locale' => $data['locale'] ?? ($actor->locale ?: app()->getLocale()),
            'notes' => $data['notes'] ?? null,
            'terms' => (string) SettingsStore::get('invoice_terms', ''),
            'created_by' => $actor->id,
        ]);

        $this->snapshotCustomer($invoice, $customer);

        if (! $asDraft) {
            $invoice->issued_at = now();
            $invoice->issued_by = $actor->id;
        }

        $invoice->save();

        return $invoice;
    }

    private function replaceItems(Invoice $invoice, array $items): void
    {
        foreach (array_values($items) as $index => $item) {
            $quantity = Money::normalize($item['quantity']);
            $unit = Money::normalize($item['unit_price']);
            $lineDiscount = Money::normalize($item['line_discount'] ?? '0');

            if (Money::cmp($quantity, '0') <= 0 || Money::cmp($unit, '0') < 0 || Money::cmp($lineDiscount, '0') < 0) {
                throw ValidationException::withMessages([
                    'items' => __('invoices.item_invalid'),
                ]);
            }

            $gross = Money::mul($quantity, $unit);

            if (Money::cmp($lineDiscount, $gross) > 0) {
                throw ValidationException::withMessages([
                    'items' => __('invoices.item_invalid'),
                ]);
            }

            InvoiceItem::query()->create([
                'invoice_id' => $invoice->id,
                'description' => $item['description'],
                'description_locked' => true,
                'quantity' => $quantity,
                'unit_price' => $unit,
                'line_discount' => $lineDiscount,
                'line_total' => Money::sub($gross, $lineDiscount),
                'sort_order' => $index,
            ]);
        }
    }

    private function snapshotCustomer(Invoice $invoice, Customer $customer): void
    {
        $invoice->bill_to_name = $customer->full_name;
        $invoice->bill_to_company = $customer->company_name;
        $invoice->bill_to_email = $customer->email;
        $invoice->bill_to_phone = $customer->phone;
        $invoice->bill_to_address = $customer->billingAddress();
    }

    private function assertDraft(Invoice $invoice): void
    {
        if (! $invoice->isEditable()) {
            throw ValidationException::withMessages([
                'invoice' => __('invoices.locked'),
            ]);
        }
    }

    private function assertNoOpenInvoice(int $subscriptionId): void
    {
        $exists = Invoice::query()
            ->where('subscription_id', $subscriptionId)
            ->whereNull('cancelled_at')
            ->lockForUpdate()
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'subscription_id' => __('invoices.duplicate_subscription'),
            ]);
        }
    }

    private function split(string $total, int $count): array
    {
        $base = bcdiv(Money::normalize($total), (string) $count, 2);
        $amounts = array_fill(0, $count, $base);
        $assigned = bcmul($base, (string) ($count - 1), 2);
        $amounts[$count - 1] = Money::sub($total, $assigned);

        return $amounts;
    }

    private function subscriptionLine(Subscription $subscription, string $locale): string
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);
        $description = __('invoices.line.subscription', [
            'plan' => $subscription->plan->name($locale),
            'cycle' => __('subscriptions.cycles.'.$subscription->billing_cycle),
            'start' => $subscription->start_date->toDateString(),
            'end' => $subscription->end_date->toDateString(),
        ]);
        app()->setLocale($previous);

        return $description;
    }
}

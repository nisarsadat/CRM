<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRenewal;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Money;
use App\Support\SettingsStore;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    public function __construct(private InvoiceService $invoices) {}

    public function preview(int $planId, string $cycle, string $startDate, mixed $price = null, mixed $discount = null): array
    {
        $plan = SubscriptionPlan::query()->findOrFail($planId);
        $priceRow = $plan->priceFor($cycle);

        if (! $priceRow) {
            throw ValidationException::withMessages([
                'billing_cycle' => __('subscriptions.missing_price'),
            ]);
        }

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Subscription::endDateFor($start, $cycle);
        $list = Money::normalize($priceRow->price);
        $charged = ($price === null || $price === '') ? $list : Money::normalize($price);
        $discountAmount = Money::normalize($discount ?? '0');
        $this->assertAmounts($charged, $discountAmount);
        $today = Carbon::today()->startOfDay();

        return [
            'list_price' => $list,
            'price' => $charged,
            'discount' => $discountAmount,
            'total' => Money::sub($charged, $discountAmount),
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'remaining_days' => $end->lt($today) ? 0 : (int) round($today->diffInDays($end)),
        ];
    }

    public function create(array $data, User $actor): Subscription
    {
        return DB::transaction(function () use ($data, $actor) {
            $customerId = (int) $data['customer_id'];
            $customer = \App\Models\Customer::query()->lockForUpdate()->findOrFail($customerId);

            if ($customer->archived_at) {
                throw ValidationException::withMessages([
                    'customer_id' => __('subscriptions.customer_archived'),
                ]);
            }

            $built = $this->amounts($data);
            $start = Carbon::parse($data['start_date'])->startOfDay();
            $end = Subscription::endDateFor($start, $data['billing_cycle']);
            $this->assertNoOverlap($customer->id, $start, $end);

            $subscription = Subscription::query()->create([
                'customer_id' => $customer->id,
                'plan_id' => $built['plan']->id,
                'plan_price_id' => $built['price_row']->id,
                'billing_cycle' => $data['billing_cycle'],
                'list_price' => $built['list_price'],
                'price' => $built['price'],
                'discount' => $built['discount'],
                'total' => $built['total'],
                'currency' => 'USD',
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'status' => 'pending',
                'change_type' => 'new',
                'software_access_enabled' => true,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            $subscription->syncStoredStatus();

            if ($this->shouldInvoice($data)) {
                $this->invoices->createFromSubscription($subscription, $actor, [
                    'as_draft' => (bool) ($data['invoice_as_draft'] ?? false),
                ]);
            }

            ActivityLogger::log('subscription.created', __('activity.subscription_created', [
                'customer' => $customer->displayName(),
                'plan' => $built['plan']->name(),
            ]), $subscription);

            return $subscription->fresh(['plan', 'customer']);
        });
    }

    public function change(Subscription $previous, array $data, User $actor): Subscription
    {
        return DB::transaction(function () use ($previous, $data, $actor) {
            $previous = Subscription::query()->lockForUpdate()->findOrFail($previous->id);

            if ($previous->cancelled_at) {
                throw ValidationException::withMessages([
                    'subscription' => __('subscriptions.already_cancelled'),
                ]);
            }

            $previous->load('plan', 'customer');
            $built = $this->amounts($data);
            $mode = $data['renewal_mode'];
            $originalEnd = $previous->end_date->copy()->startOfDay();
            $start = $mode === 'from_expiration'
                ? $originalEnd->copy()->addDay()
                : Carbon::parse($data['start_date'])->startOfDay();
            $end = Subscription::endDateFor($start, $data['billing_cycle']);
            $official = $originalEnd->copy()->addDay();

            $overlaps = $start->lte($originalEnd) && $end->gte($previous->start_date->copy()->startOfDay());

            if ($overlaps) {
                if ($start->lte($previous->start_date)) {
                    throw ValidationException::withMessages([
                        'start_date' => __('subscriptions.overlap'),
                    ]);
                }

                $previous->forceFill([
                    'original_end_date' => $previous->original_end_date ?? $previous->end_date->toDateString(),
                    'end_date' => $start->copy()->subDay()->toDateString(),
                    'updated_by' => $actor->id,
                ])->save();
                $previous->syncStoredStatus();
                $timing = 'early';
            } elseif ($start->equalTo($official)) {
                $timing = 'on_time';
            } elseif ($start->gt($official)) {
                $timing = 'late';
            } else {
                $timing = 'early';
            }

            $this->assertNoOverlap($previous->customer_id, $start, $end);

            $changeType = $built['plan']->id === $previous->plan_id
                ? 'renewal'
                : ($built['plan']->sort_order >= $previous->plan->sort_order ? 'upgrade' : 'downgrade');

            $subscription = Subscription::query()->create([
                'customer_id' => $previous->customer_id,
                'plan_id' => $built['plan']->id,
                'plan_price_id' => $built['price_row']->id,
                'billing_cycle' => $data['billing_cycle'],
                'list_price' => $built['list_price'],
                'price' => $built['price'],
                'discount' => $built['discount'],
                'total' => $built['total'],
                'currency' => 'USD',
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'status' => 'pending',
                'change_type' => $changeType,
                'software_access_enabled' => $previous->software_access_enabled,
                'renewed_from_id' => $previous->id,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);
            $subscription->syncStoredStatus();

            SubscriptionRenewal::query()->create([
                'subscription_id' => $subscription->id,
                'previous_subscription_id' => $previous->id,
                'change_type' => $changeType,
                'renewal_mode' => $mode,
                'timing' => $timing,
                'previous_plan_id' => $previous->plan_id,
                'new_plan_id' => $built['plan']->id,
                'previous_end_date' => $originalEnd->toDateString(),
                'new_start_date' => $start->toDateString(),
                'new_end_date' => $end->toDateString(),
                'price' => $built['price'],
                'discount' => $built['discount'],
                'total' => $built['total'],
                'notes' => $data['notes'] ?? null,
                'performed_by' => $actor->id,
            ]);

            if ($this->shouldInvoice($data)) {
                $this->invoices->createFromSubscription($subscription, $actor, [
                    'as_draft' => (bool) ($data['invoice_as_draft'] ?? false),
                ]);
            }

            ActivityLogger::log('subscription.'.$changeType, __('activity.subscription_changed', [
                'type' => __('subscriptions.change_types.'.$changeType),
                'customer' => $previous->customer->displayName(),
            ]), $subscription, ['timing' => $timing, 'previous_id' => $previous->id]);

            return $subscription->fresh(['plan', 'customer']);
        });
    }

    public function cancel(Subscription $subscription, string $reason, User $actor): Subscription
    {
        return DB::transaction(function () use ($subscription, $reason, $actor) {
            $subscription = Subscription::query()->lockForUpdate()->findOrFail($subscription->id);

            if ($subscription->cancelled_at) {
                throw ValidationException::withMessages([
                    'subscription' => __('subscriptions.already_cancelled'),
                ]);
            }

            $subscription->forceFill([
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
                'cancelled_by' => $actor->id,
                'status' => 'cancelled',
                'updated_by' => $actor->id,
            ])->save();

            ActivityLogger::log('subscription.cancelled', __('activity.subscription_cancelled', [
                'customer' => $subscription->customer->displayName(),
            ]), $subscription);

            return $subscription;
        });
    }

    public function setSoftwareAccess(Subscription $subscription, bool $enabled, User $actor): Subscription
    {
        $subscription->forceFill([
            'software_access_enabled' => $enabled,
            'updated_by' => $actor->id,
        ])->save();

        ActivityLogger::log('subscription.access', __('activity.subscription_access', [
            'state' => $enabled ? __('subscriptions.access_on') : __('subscriptions.access_off'),
        ]), $subscription);

        return $subscription;
    }

    public function assertNoOverlap(int $customerId, Carbon $start, Carbon $end, ?int $ignoreId = null): void
    {
        $exists = Subscription::query()
            ->open()
            ->where('customer_id', $customerId)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'start_date' => __('subscriptions.overlap'),
            ]);
        }
    }

    private function amounts(array $data): array
    {
        $plan = SubscriptionPlan::query()->findOrFail($data['plan_id']);

        if (! $plan->is_active) {
            throw ValidationException::withMessages([
                'plan_id' => __('subscriptions.plan_inactive'),
            ]);
        }

        $priceRow = $plan->priceFor($data['billing_cycle']);

        if (! $priceRow) {
            throw ValidationException::withMessages([
                'billing_cycle' => __('subscriptions.missing_price'),
            ]);
        }

        $list = Money::normalize($priceRow->price);
        $price = ! array_key_exists('price', $data) || $data['price'] === null || $data['price'] === ''
            ? $list
            : Money::normalize($data['price']);
        $discount = Money::normalize($data['discount'] ?? '0');
        $this->assertAmounts($price, $discount);

        return [
            'plan' => $plan,
            'price_row' => $priceRow,
            'list_price' => $list,
            'price' => $price,
            'discount' => $discount,
            'total' => Money::sub($price, $discount),
        ];
    }

    private function assertAmounts(string $price, string $discount): void
    {
        if (Money::cmp($price, '0') < 0 || Money::cmp($discount, '0') < 0 || Money::cmp($discount, $price) > 0) {
            throw ValidationException::withMessages([
                'discount' => __('subscriptions.invalid_discount'),
            ]);
        }
    }

    private function shouldInvoice(array $data): bool
    {
        if (array_key_exists('generate_invoice', $data)) {
            return (bool) $data['generate_invoice'];
        }

        return (bool) SettingsStore::get('auto_generate_invoice', true);
    }
}

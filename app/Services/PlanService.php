<?php

namespace App\Services;

use App\Models\PlanPrice;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlanService
{
    public function setPrice(SubscriptionPlan $plan, string $cycle, mixed $price, User $actor): PlanPrice
    {
        if (! in_array($cycle, ['monthly', 'quarterly', 'yearly'], true)) {
            throw ValidationException::withMessages([
                'billing_cycle' => __('subscriptions.missing_price'),
            ]);
        }

        $price = Money::normalize($price);

        if (Money::cmp($price, '0') < 0) {
            throw ValidationException::withMessages([
                'price' => __('plans.price_invalid'),
            ]);
        }

        return DB::transaction(function () use ($plan, $cycle, $price, $actor) {
            $current = PlanPrice::query()
                ->where('plan_id', $plan->id)
                ->where('billing_cycle', $cycle)
                ->where('is_current', true)
                ->lockForUpdate()
                ->first();

            if ($current && Money::cmp($current->price, $price) === 0) {
                return $current;
            }

            if ($current) {
                $current->forceFill([
                    'is_current' => false,
                    'effective_to' => now(),
                ])->save();
            }

            $created = PlanPrice::query()->create([
                'plan_id' => $plan->id,
                'billing_cycle' => $cycle,
                'price' => $price,
                'currency' => 'USD',
                'effective_from' => now(),
                'is_current' => true,
                'created_by' => $actor->id,
            ]);

            ActivityLogger::log('plan.price_changed', __('activity.plan_price_changed', [
                'plan' => $plan->name(),
                'cycle' => __('subscriptions.cycles.'.$cycle),
                'price' => Money::format($price),
            ]), $plan);

            return $created;
        });
    }
}

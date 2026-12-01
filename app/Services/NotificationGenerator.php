<?php

namespace App\Services;

use App\Models\CrmNotification;
use App\Models\InstallmentSchedule;
use App\Models\Invoice;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Money;
use App\Support\SettingsStore;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class NotificationGenerator
{
    public function generate(): int
    {
        $users = User::query()
            ->where('is_active', true)
            ->with(['role.permissions', 'permissions'])
            ->get()
            ->filter(fn (User $user) => $user->hasPermission('notifications.view'))
            ->values();

        if ($users->isEmpty()) {
            return 0;
        }

        $created = 0;
        $created += $this->subscriptions($users);
        $created += $this->invoices($users);
        $created += $this->installments($users);

        return $created;
    }

    private function subscriptions(Collection $users): int
    {
        $created = 0;
        $intervals = SettingsStore::notificationIntervals();
        $window = $intervals === [] ? 30 : max($intervals);
        $today = Carbon::today();

        Subscription::query()
            ->open()
            ->with(['customer', 'plan'])
            ->orderBy('id')
            ->chunkById(200, function ($subscriptions) use (&$created, $users, $intervals, $window, $today) {
                foreach ($subscriptions as $subscription) {
                    $days = $subscription->remainingDays($today);
                    $status = $subscription->calculatedStatus($today);
                    $params = [
                        'customer' => $subscription->customer->displayName(),
                        'plan' => $subscription->plan->name(),
                        'days' => (string) $days,
                        'date' => $subscription->end_date->toDateString(),
                        'subscription_id' => $subscription->id,
                    ];

                    if ($status === 'expired') {
                        $created += $this->notify($users, 'subscription_expired', $params, 'subscription:'.$subscription->id.':expired:'.$params['date'], 'subscriptions.view');
                        continue;
                    }

                    if (in_array($days, $intervals, true)) {
                        $created += $this->notify($users, 'subscription_expiring', $params, 'subscription:'.$subscription->id.':expiring:'.$days, 'subscriptions.view');
                    }

                    if ($days <= $window) {
                        $created += $this->notify($users, 'subscription_renewal', $params, 'subscription:'.$subscription->id.':renewal:'.$params['date'], 'subscriptions.view');
                    }
                }
            });

        return $created;
    }

    private function invoices(Collection $users): int
    {
        $created = 0;
        $today = Carbon::today()->toDateString();

        Invoice::query()
            ->open()
            ->where('balance', '>', 0)
            ->with('customer')
            ->orderBy('id')
            ->chunkById(200, function ($invoices) use (&$created, $users, $today) {
                foreach ($invoices as $invoice) {
                    $params = [
                        'customer' => $invoice->customer->displayName(),
                        'number' => $invoice->invoice_number,
                        'amount' => Money::format($invoice->balance),
                        'date' => $invoice->due_date->toDateString(),
                        'invoice_id' => $invoice->id,
                    ];

                    if ($invoice->due_date->toDateString() < $today) {
                        $created += $this->notify($users, 'invoice_overdue', $params, 'invoice:'.$invoice->id.':overdue', 'invoices.view');
                    } elseif (Money::cmp($invoice->paid_amount, '0') <= 0) {
                        $created += $this->notify($users, 'invoice_unpaid', $params, 'invoice:'.$invoice->id.':unpaid', 'invoices.view');
                    }
                }
            });

        return $created;
    }

    private function installments(Collection $users): int
    {
        $created = 0;
        $today = Carbon::today();
        $until = $today->copy()->addDays(max(1, (int) SettingsStore::get('installment_reminder_days', 3)));

        InstallmentSchedule::query()
            ->whereColumn('paid_amount', '<', 'amount')
            ->whereHas('invoice', fn ($query) => $query->open())
            ->with('invoice.customer')
            ->orderBy('id')
            ->chunkById(200, function ($rows) use (&$created, $users, $today, $until) {
                foreach ($rows as $row) {
                    $due = $row->due_date->copy()->startOfDay();
                    $params = [
                        'customer' => $row->invoice->customer->displayName(),
                        'number' => $row->invoice->invoice_number,
                        'amount' => Money::format($row->remaining()),
                        'date' => $row->due_date->toDateString(),
                        'invoice_id' => $row->invoice_id,
                        'sequence' => (string) $row->sequence,
                    ];

                    if ($due->lt($today)) {
                        $created += $this->notify($users, 'installment_overdue', $params, 'installment:'.$row->id.':overdue', 'installments.view');
                    } elseif ($due->lte($until)) {
                        $created += $this->notify($users, 'installment_upcoming', $params, 'installment:'.$row->id.':upcoming:'.$params['date'], 'installments.view');
                    }
                }
            });

        return $created;
    }

    private function notify(Collection $users, string $type, array $params, string $key, string $permission): int
    {
        $created = 0;

        foreach ($users as $user) {
            if (! $user->hasPermission($permission)) {
                continue;
            }

            $notification = CrmNotification::query()->firstOrCreate(
                ['user_id' => $user->id, 'dedupe_key' => $key],
                ['type' => $type, 'params' => $params],
            );

            if ($notification->wasRecentlyCreated) {
                $created++;
            }
        }

        return $created;
    }
}

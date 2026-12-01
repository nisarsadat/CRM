<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\InstallmentSchedule;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Support\Money;
use App\Support\SettingsStore;
use Illuminate\Support\Carbon;

class DashboardService
{
    public function stats(): array
    {
        $today = Carbon::today();
        $todayString = $today->toDateString();
        $soon = $today->copy()->addDays(SettingsStore::expiringSoonDays())->toDateString();
        $month = $today->copy()->startOfMonth()->toDateString();
        $year = $today->copy()->startOfYear()->toDateString();

        $customers = Customer::query()->notArchived();

        return [
            'customers_total' => (clone $customers)->count(),
            'customers_active' => (clone $customers)->whereHas('subscriptions', fn ($q) => $q->covering($todayString))->count(),
            'customers_expiring' => (clone $customers)->whereHas('subscriptions', fn ($q) => $q->covering($todayString)->whereDate('end_date', '<=', $soon))
                ->whereDoesntHave('subscriptions', fn ($q) => $q->covering($todayString)->whereDate('end_date', '>', $soon))->count(),
            'customers_expired' => (clone $customers)
                ->whereDoesntHave('subscriptions', fn ($q) => $q->open()->whereDate('end_date', '>=', $todayString))
                ->whereHas('subscriptions', fn ($q) => $q->open()->whereDate('end_date', '<', $todayString))
                ->count(),
            'customers_new' => (clone $customers)->whereDate('registered_at', '>=', $month)->count(),
            'revenue_total' => $this->paymentsSum(),
            'revenue_month' => $this->paymentsSum($month, $todayString),
            'revenue_year' => $this->paymentsSum($year, $todayString),
            'outstanding' => $this->outstanding(),
            'invoices_paid' => Invoice::query()->paymentState('paid')->count(),
            'invoices_unpaid' => Invoice::query()->open()->where('paid_amount', '<=', 0)->where('balance', '>', 0)->count(),
            'invoices_partial' => Invoice::query()->open()->where('paid_amount', '>', 0)->where('balance', '>', 0)->count(),
            'invoices_overdue' => Invoice::query()->paymentState('overdue')->count(),
            'installments_upcoming' => InstallmentSchedule::query()
                ->whereColumn('paid_amount', '<', 'amount')
                ->whereDate('due_date', '>=', $todayString)
                ->whereDate('due_date', '<=', $today->copy()->addDays(14)->toDateString())
                ->whereHas('invoice', fn ($q) => $q->open())
                ->count(),
        ];
    }

    public function charts(): array
    {
        $start = Carbon::today()->startOfMonth()->subMonths(11);
        $months = collect(range(0, 11))->map(fn ($i) => $start->copy()->addMonths($i));

        $revenueRows = Payment::query()
            ->where('status', 'completed')
            ->whereDate('payment_date', '>=', $start->toDateString())
            ->selectRaw('YEAR(payment_date) as year, MONTH(payment_date) as month, SUM(amount) as total')
            ->groupBy('year', 'month')
            ->get();

        $customerRows = Customer::query()
            ->whereDate('registered_at', '>=', $start->toDateString())
            ->selectRaw('YEAR(registered_at) as year, MONTH(registered_at) as month, COUNT(*) as total')
            ->groupBy('year', 'month')
            ->get();

        $categories = $months->map(fn (Carbon $month) => $month->format('M Y'))->all();
        $revenue = $months->map(function (Carbon $month) use ($revenueRows) {
            $row = $revenueRows->first(fn ($item) => (int) $item->year === $month->year && (int) $item->month === $month->month);

            return (float) Money::normalize($row->total ?? '0');
        })->all();
        $customers = $months->map(function (Carbon $month) use ($customerRows) {
            $row = $customerRows->first(fn ($item) => (int) $item->year === $month->year && (int) $item->month === $month->month);

            return (int) ($row->total ?? 0);
        })->all();

        $today = Carbon::today()->toDateString();
        $distribution = SubscriptionPlan::query()
            ->withCount(['subscriptions as active_count' => fn ($q) => $q->covering($today)])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (SubscriptionPlan $plan) => [
                'label' => $plan->name(),
                'value' => (int) $plan->active_count,
            ])
            ->filter(fn ($row) => $row['value'] > 0)
            ->values()
            ->all();

        return [
            'categories' => $categories,
            'revenue' => $revenue,
            'customers' => $customers,
            'distribution' => $distribution,
        ];
    }

    public function lists(): array
    {
        $today = Carbon::today()->toDateString();
        $until = Carbon::today()->addDays(SettingsStore::expiringSoonDays())->toDateString();

        return [
            'payments' => Payment::query()
                ->with(['customer', 'method'])
                ->latest('payment_date')
                ->latest('id')
                ->limit(8)
                ->get()
                ->map(fn (Payment $payment) => [
                    'id' => $payment->id,
                    'receipt_number' => $payment->receipt_number,
                    'customer' => $payment->customer->displayName(),
                    'method' => $payment->method->name,
                    'amount' => (string) $payment->amount,
                    'status' => $payment->status,
                    'payment_date' => $payment->payment_date->toDateString(),
                ])->all(),
            'activities' => ActivityLog::query()
                ->with('user')
                ->latest()
                ->limit(8)
                ->get()
                ->map(fn (ActivityLog $log) => [
                    'id' => $log->id,
                    'description' => $log->description,
                    'user' => $log->user?->name,
                    'created_at' => $log->created_at?->toIso8601String(),
                ])->all(),
            'renewals' => Subscription::query()
                ->with(['customer', 'plan'])
                ->open()
                ->whereDate('end_date', '>=', $today)
                ->whereDate('end_date', '<=', $until)
                ->orderBy('end_date')
                ->limit(8)
                ->get()
                ->map(fn (Subscription $subscription) => [
                    'id' => $subscription->id,
                    'customer' => $subscription->customer->displayName(),
                    'plan' => $subscription->plan->name(),
                    'end_date' => $subscription->end_date->toDateString(),
                    'remaining_days' => $subscription->remainingDays(),
                    'status' => $subscription->calculatedStatus(),
                ])->all(),
        ];
    }

    private function paymentsSum(?string $from = null, ?string $to = null): string
    {
        $query = Payment::query()->where('status', 'completed');

        if ($from) {
            $query->whereDate('payment_date', '>=', $from);
        }

        if ($to) {
            $query->whereDate('payment_date', '<=', $to);
        }

        return Money::normalize($query->selectRaw('COALESCE(SUM(amount), 0) as aggregate')->value('aggregate'));
    }

    private function outstanding(): string
    {
        return Money::normalize(
            Invoice::query()->open()->selectRaw('COALESCE(SUM(balance), 0) as aggregate')->value('aggregate')
        );
    }
}

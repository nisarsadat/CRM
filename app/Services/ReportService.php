<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\InstallmentSchedule;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRenewal;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class ReportService
{
    public function types(): array
    {
        return [
            'customer_report',
            'active_customers',
            'expired_customers',
            'expiring_subscriptions',
            'new_customers',
            'customers_by_plan',
            'customers_by_type',
            'revenue',
            'revenue_by_plan',
            'revenue_by_customer',
            'invoices',
            'partial_payments',
            'outstanding',
            'installments',
            'overdue',
            'renewals',
            'retention',
            'employee_activity',
        ];
    }

    public function run(string $type, array $filters, bool $paginate = true): array
    {
        if (! in_array($type, $this->types(), true)) {
            $type = 'revenue';
        }

        return match ($type) {
            'customer_report' => $this->customerReport($filters, $paginate),
            'active_customers' => $this->customers($filters, 'active', $paginate),
            'expired_customers' => $this->customers($filters, 'expired', $paginate),
            'new_customers' => $this->customers($filters, 'new', $paginate),
            'customers_by_type' => $this->customersByType($filters),
            'customers_by_plan' => $this->customersByPlan($filters),
            'expiring_subscriptions' => $this->subscriptions($filters, 'expiring_soon', $paginate),
            'renewals' => $this->renewals($filters, $paginate),
            'retention' => $this->retention($filters),
            'revenue' => $this->revenue($filters),
            'revenue_by_plan' => $this->revenueByPlan($filters),
            'revenue_by_customer' => $this->revenueByCustomer($filters, $paginate),
            'invoices' => $this->invoices($filters, $paginate),
            'partial_payments' => $this->invoices($filters, $paginate, 'partial'),
            'outstanding' => $this->invoices($filters, $paginate, 'outstanding'),
            'overdue' => $this->overdue($filters, $paginate),
            'installments' => $this->installments($filters, $paginate),
            'employee_activity' => $this->activity($filters, $paginate),
        };
    }

    private function customerReport(array $filters, bool $paginate): array
    {
        $query = Customer::query()
            ->notArchived()
            ->with(['subscriptions' => fn ($subscriptions) => $subscriptions->with('plan')->orderByDesc('start_date')->orderByDesc('id')])
            ->withSum(['invoices as outstanding_sum' => fn ($invoices) => $invoices->whereNotNull('issued_at')->whereNull('cancelled_at')], 'balance')
            ->search($filters['q'] ?? null);

        if (in_array($filters['customer_type'] ?? '', ['individual', 'corporate'], true)) {
            $query->where('type', $filters['customer_type']);
        }
        if (! empty($filters['customer_id'])) {
            $query->whereKey($filters['customer_id']);
        }
        if (! empty($filters['plan_id'])) {
            $query->whereHas('subscriptions', fn ($subscriptions) => $subscriptions->where('plan_id', $filters['plan_id']));
        }

        $query->orderBy('full_name');
        $today = Carbon::today();
        $rows = $this->collect($query, $paginate, function (Customer $customer) use ($today) {
            $subscriptions = $customer->subscriptions;
            $current = $subscriptions->first(fn (Subscription $subscription) => ! $subscription->cancelled_at && $subscription->start_date->lte($today) && $subscription->end_date->gte($today))
                ?? $subscriptions->first();

            return [
                'customer_id' => $customer->id,
                'code' => $customer->customer_code,
                'name' => $customer->displayName(),
                'type' => $customer->type,
                'phone' => $customer->phone,
                'city' => $customer->city,
                'plan' => $current?->plan?->name() ?? '',
                'cycle' => $current?->billing_cycle ?? '',
                'start_date' => $current?->start_date?->toDateString() ?? '',
                'end_date' => $current?->end_date?->toDateString() ?? '',
                'remaining_days' => $current ? $current->remainingDays($today) : '',
                'status' => $current ? $current->calculatedStatus($today) : '',
                'outstanding' => Money::normalize($customer->outstanding_sum ?? '0'),
                'history' => $subscriptions->map(fn (Subscription $subscription) => [
                    'plan' => $subscription->plan?->name(),
                    'cycle' => $subscription->billing_cycle,
                    'start_date' => $subscription->start_date->toDateString(),
                    'end_date' => $subscription->end_date->toDateString(),
                    'remaining_days' => $subscription->remainingDays($today),
                    'list_price' => (string) $subscription->list_price,
                    'total' => (string) $subscription->total,
                    'status' => $subscription->calculatedStatus($today),
                    'change_type' => $subscription->change_type,
                ])->values()->all(),
            ];
        });

        return $this->pack('customer_report', [
            ['key' => 'code'],
            ['key' => 'name'],
            ['key' => 'type', 'format' => 'customer_type'],
            ['key' => 'phone'],
            ['key' => 'city'],
            ['key' => 'plan'],
            ['key' => 'cycle', 'format' => 'cycle'],
            ['key' => 'start_date', 'format' => 'date'],
            ['key' => 'end_date', 'format' => 'date'],
            ['key' => 'remaining_days', 'format' => 'number'],
            ['key' => 'status', 'format' => 'status'],
            ['key' => 'outstanding', 'format' => 'money'],
        ], $rows, [
            ['key' => 'count', 'value' => (string) $rows['total'], 'format' => 'number'],
            ['key' => 'outstanding', 'value' => Money::sum(collect($rows['data'])->pluck('outstanding')), 'format' => 'money'],
        ]);
    }

    private function customers(array $filters, string $state, bool $paginate): array
    {
        $query = Customer::query()->with('subscriptions.plan')->search($filters['q'] ?? null);

        if ($state === 'new') {
            $query->notArchived();
            $this->between($query, 'registered_at', $filters);
        } else {
            $query->subscriptionState($state === 'active' ? 'active' : 'expired');
            if (($filters['archived'] ?? '') !== 'include') {
                $query->notArchived();
            }
        }

        if (in_array($filters['customer_type'] ?? '', ['individual', 'corporate'], true)) {
            $query->where('type', $filters['customer_type']);
        }

        if (! empty($filters['plan_id'])) {
            $query->whereHas('subscriptions', fn ($q) => $q->where('plan_id', $filters['plan_id'])->open());
        }

        $query->orderBy('full_name');
        $rows = $this->collect($query, $paginate, fn (Customer $customer) => [
            'code' => $customer->customer_code,
            'name' => $customer->displayName(),
            'type' => $customer->type,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'registered_at' => $customer->registered_at?->toDateString(),
            'outstanding' => $customer->outstandingBalance(),
        ]);

        return $this->pack('customers', [
            ['key' => 'code'],
            ['key' => 'name'],
            ['key' => 'type', 'format' => 'customer_type'],
            ['key' => 'phone'],
            ['key' => 'email'],
            ['key' => 'registered_at', 'format' => 'date'],
            ['key' => 'outstanding', 'format' => 'money'],
        ], $rows, [
            ['key' => 'count', 'value' => (string) $rows['total'], 'format' => 'number'],
        ]);
    }

    private function customersByType(array $filters): array
    {
        $query = Customer::query()->notArchived();
        $this->between($query, 'registered_at', $filters);
        $rows = $query->selectRaw('type, COUNT(*) as total')->groupBy('type')->get()->map(fn ($row) => [
            'type' => $row->type,
            'customers' => (int) $row->total,
        ])->all();

        return $this->pack('customers_by_type', [
            ['key' => 'type', 'format' => 'customer_type'],
            ['key' => 'customers', 'format' => 'number'],
        ], $this->staticRows($rows), [], [
            'categories' => array_column($rows, 'type'),
            'series' => [['name' => 'customers', 'data' => array_map('intval', array_column($rows, 'customers'))]],
        ]);
    }

    private function customersByPlan(array $filters): array
    {
        $today = Carbon::today()->toDateString();
        $plans = SubscriptionPlan::query()->orderBy('sort_order')->get()->map(function (SubscriptionPlan $plan) use ($today, $filters) {
            $query = $plan->subscriptions()->open()->whereDate('end_date', '>=', $today)->whereDate('start_date', '<=', $today);
            if (! empty($filters['plan_id']) && (int) $filters['plan_id'] !== $plan->id) {
                return null;
            }

            return [
                'plan' => $plan->name(),
                'customers' => (clone $query)->distinct('customer_id')->count('customer_id'),
            ];
        })->filter()->values()->all();

        return $this->pack('customers_by_plan', [
            ['key' => 'plan'],
            ['key' => 'customers', 'format' => 'number'],
        ], $this->staticRows($plans), [], [
            'categories' => array_column($plans, 'plan'),
            'series' => [['name' => 'customers', 'data' => array_map('intval', array_column($plans, 'customers'))]],
        ]);
    }

    private function subscriptions(array $filters, string $state, bool $paginate): array
    {
        $query = Subscription::query()->with(['customer', 'plan'])->withState($state);
        $this->between($query, 'end_date', $filters);
        if (! empty($filters['plan_id'])) {
            $query->where('plan_id', $filters['plan_id']);
        }
        if (! empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }
        $query->orderBy('end_date');

        $rows = $this->collect($query, $paginate, fn (Subscription $subscription) => [
            'customer' => $subscription->customer->displayName(),
            'plan' => $subscription->plan->name(),
            'cycle' => $subscription->billing_cycle,
            'start_date' => $subscription->start_date->toDateString(),
            'end_date' => $subscription->end_date->toDateString(),
            'remaining_days' => $subscription->remainingDays(),
            'status' => $subscription->calculatedStatus(),
            'total' => (string) $subscription->total,
        ]);

        return $this->pack('subscriptions', [
            ['key' => 'customer'],
            ['key' => 'plan'],
            ['key' => 'cycle', 'format' => 'cycle'],
            ['key' => 'start_date', 'format' => 'date'],
            ['key' => 'end_date', 'format' => 'date'],
            ['key' => 'remaining_days', 'format' => 'number'],
            ['key' => 'status', 'format' => 'status'],
            ['key' => 'total', 'format' => 'money'],
        ], $rows, [
            ['key' => 'count', 'value' => (string) $rows['total'], 'format' => 'number'],
        ]);
    }

    private function renewals(array $filters, bool $paginate): array
    {
        $query = SubscriptionRenewal::query()->with(['subscription.customer', 'subscription.plan']);
        $this->between($query, 'new_start_date', $filters);
        if (! empty($filters['plan_id'])) {
            $query->where('new_plan_id', $filters['plan_id']);
        }
        $query->latest('new_start_date');
        $rows = $this->collect($query, $paginate, fn (SubscriptionRenewal $renewal) => [
            'customer' => $renewal->subscription->customer->displayName(),
            'plan' => $renewal->subscription->plan->name(),
            'change_type' => $renewal->change_type,
            'timing' => $renewal->timing,
            'start_date' => $renewal->new_start_date->toDateString(),
            'end_date' => $renewal->new_end_date->toDateString(),
            'total' => (string) $renewal->total,
        ]);

        return $this->pack('renewals', [
            ['key' => 'customer'],
            ['key' => 'plan'],
            ['key' => 'change_type', 'format' => 'change_type'],
            ['key' => 'timing', 'format' => 'timing'],
            ['key' => 'start_date', 'format' => 'date'],
            ['key' => 'end_date', 'format' => 'date'],
            ['key' => 'total', 'format' => 'money'],
        ], $rows, [
            ['key' => 'count', 'value' => (string) $rows['total'], 'format' => 'number'],
        ]);
    }

    private function retention(array $filters): array
    {
        $query = Subscription::query()->open();
        $this->between($query, 'end_date', $filters);
        $ended = (clone $query)->count();
        $retained = (clone $query)->whereExists(function ($sub) {
            $sub->selectRaw('1')
                ->from('subscriptions as next')
                ->whereColumn('next.customer_id', 'subscriptions.customer_id')
                ->whereColumn('next.start_date', '>', 'subscriptions.end_date')
                ->whereNull('next.cancelled_at');
        })->count();
        $rate = $ended > 0 ? number_format(($retained / $ended) * 100, 2, '.', '') : '0.00';

        $rows = [[
            'ended' => $ended,
            'retained' => $retained,
            'rate' => $rate,
        ]];

        return $this->pack('retention', [
            ['key' => 'ended', 'format' => 'number'],
            ['key' => 'retained', 'format' => 'number'],
            ['key' => 'rate', 'format' => 'percent'],
        ], $this->staticRows($rows), [
            ['key' => 'rate', 'value' => $rate, 'format' => 'percent'],
            ['key' => 'retained', 'value' => (string) $retained, 'format' => 'number'],
            ['key' => 'ended', 'value' => (string) $ended, 'format' => 'number'],
        ], [
            'categories' => ['retained', 'not_retained'],
            'series' => [['name' => 'customers', 'data' => [$retained, max(0, $ended - $retained)]]],
        ]);
    }

    private function revenue(array $filters): array
    {
        $group = $this->group($filters);
        $expression = $this->groupExpression('payment_date', $group);
        $query = Payment::query()->where('status', 'completed');
        $this->between($query, 'payment_date', $filters);
        $rows = $query->selectRaw($expression.' as period, SUM(amount) as collected')
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->map(fn ($row) => [
                'period' => (string) $row->period,
                'collected' => Money::normalize($row->collected),
            ])->all();

        $invoiced = $this->invoiced($filters);
        $collected = Money::sum(array_column($rows, 'collected'));
        $outstanding = $this->outstanding($filters);

        return $this->pack('revenue', [
            ['key' => 'period'],
            ['key' => 'collected', 'format' => 'money'],
        ], $this->staticRows($rows), [
            ['key' => 'collected', 'value' => $collected, 'format' => 'money'],
            ['key' => 'invoiced', 'value' => $invoiced, 'format' => 'money'],
            ['key' => 'outstanding', 'value' => $outstanding, 'format' => 'money'],
        ], [
            'categories' => array_column($rows, 'period'),
            'series' => [['name' => 'collected', 'data' => array_map(fn ($v) => (float) $v, array_column($rows, 'collected'))]],
        ]);
    }

    private function revenueByPlan(array $filters): array
    {
        $query = Payment::query()
            ->join('invoices', 'invoices.id', '=', 'payments.invoice_id')
            ->leftJoin('subscriptions', 'subscriptions.id', '=', 'invoices.subscription_id')
            ->leftJoin('subscription_plans', 'subscription_plans.id', '=', 'subscriptions.plan_id')
            ->where('payments.status', 'completed');
        if (! empty($filters['date_from'])) {
            $query->whereDate('payments.payment_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('payments.payment_date', '<=', $filters['date_to']);
        }
        if (! empty($filters['plan_id'])) {
            $query->where('subscriptions.plan_id', $filters['plan_id']);
        }
        $rows = $query->selectRaw('COALESCE(subscription_plans.name_en, ?) as plan, SUM(payments.amount) as collected', [__('reports.unassigned')])
            ->groupBy('plan')
            ->orderByDesc('collected')
            ->get()
            ->map(fn ($row) => [
                'plan' => (string) $row->plan,
                'collected' => Money::normalize($row->collected),
            ])->all();

        return $this->pack('revenue_by_plan', [
            ['key' => 'plan'],
            ['key' => 'collected', 'format' => 'money'],
        ], $this->staticRows($rows), [
            ['key' => 'collected', 'value' => Money::sum(array_column($rows, 'collected')), 'format' => 'money'],
        ], [
            'categories' => array_column($rows, 'plan'),
            'series' => [['name' => 'collected', 'data' => array_map(fn ($v) => (float) $v, array_column($rows, 'collected'))]],
        ]);
    }

    private function revenueByCustomer(array $filters, bool $paginate): array
    {
        $query = Customer::query()
            ->leftJoin('payments', function ($join) use ($filters) {
                $join->on('payments.customer_id', '=', 'customers.id')->where('payments.status', 'completed');
                if (! empty($filters['date_from'])) {
                    $join->whereDate('payments.payment_date', '>=', $filters['date_from']);
                }
                if (! empty($filters['date_to'])) {
                    $join->whereDate('payments.payment_date', '<=', $filters['date_to']);
                }
            })
            ->selectRaw('customers.id, customers.customer_code, customers.full_name, customers.company_name, customers.type, COALESCE(SUM(payments.amount), 0) as collected')
            ->groupBy('customers.id', 'customers.customer_code', 'customers.full_name', 'customers.company_name', 'customers.type')
            ->orderByDesc('collected');

        if (! empty($filters['customer_id'])) {
            $query->where('customers.id', $filters['customer_id']);
        }

        $rows = $this->collect($query, $paginate, fn ($customer) => [
            'code' => $customer->customer_code,
            'name' => $customer->type === 'corporate' && $customer->company_name ? $customer->company_name : $customer->full_name,
            'collected' => Money::normalize($customer->collected),
        ]);

        return $this->pack('revenue_by_customer', [
            ['key' => 'code'],
            ['key' => 'name'],
            ['key' => 'collected', 'format' => 'money'],
        ], $rows, [
            ['key' => 'collected', 'value' => Money::sum(collect($rows['data'])->pluck('collected')), 'format' => 'money'],
        ]);
    }

    private function invoices(array $filters, bool $paginate, ?string $mode = null): array
    {
        $query = Invoice::query()->with('customer');
        $this->between($query, 'invoice_date', $filters);
        if (! empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }
        if (! empty($filters['status'])) {
            $query->paymentState($filters['status']);
        } elseif ($mode === 'partial') {
            $query->open()->where('paid_amount', '>', 0)->where('balance', '>', 0);
        } elseif ($mode === 'outstanding') {
            $query->open()->where('balance', '>', 0);
        }
        $query->latest('invoice_date');
        $rows = $this->collect($query, $paginate, fn (Invoice $invoice) => [
            'number' => $invoice->invoice_number,
            'customer' => $invoice->bill_to_company ?: $invoice->bill_to_name,
            'invoice_date' => $invoice->invoice_date->toDateString(),
            'due_date' => $invoice->due_date->toDateString(),
            'total' => (string) $invoice->total,
            'paid' => (string) $invoice->paid_amount,
            'balance' => (string) $invoice->balance,
            'status' => $invoice->calculatedStatus(),
        ]);
        $data = collect($rows['data']);

        return $this->pack('invoices', [
            ['key' => 'number'],
            ['key' => 'customer'],
            ['key' => 'invoice_date', 'format' => 'date'],
            ['key' => 'due_date', 'format' => 'date'],
            ['key' => 'total', 'format' => 'money'],
            ['key' => 'paid', 'format' => 'money'],
            ['key' => 'balance', 'format' => 'money'],
            ['key' => 'status', 'format' => 'status'],
        ], $rows, [
            ['key' => 'invoiced', 'value' => Money::sum($data->pluck('total')), 'format' => 'money'],
            ['key' => 'collected', 'value' => Money::sum($data->pluck('paid')), 'format' => 'money'],
            ['key' => 'outstanding', 'value' => Money::sum($data->pluck('balance')), 'format' => 'money'],
        ]);
    }

    private function overdue(array $filters, bool $paginate): array
    {
        $filters['status'] = 'overdue';

        return $this->invoices($filters, $paginate);
    }

    private function installments(array $filters, bool $paginate): array
    {
        $query = InstallmentSchedule::query()->with('invoice.customer');
        $this->between($query, 'due_date', $filters);
        if (! empty($filters['status'])) {
            $today = Carbon::today()->toDateString();
            $query = match ($filters['status']) {
                'paid' => $query->whereColumn('paid_amount', '>=', 'amount'),
                'overdue' => $query->whereColumn('paid_amount', '<', 'amount')->whereDate('due_date', '<', $today),
                'pending' => $query->where('paid_amount', '<=', 0)->whereDate('due_date', '>=', $today),
                'partial' => $query->where('paid_amount', '>', 0)->whereColumn('paid_amount', '<', 'amount')->whereDate('due_date', '>=', $today),
                default => $query,
            };
        }
        if (! empty($filters['customer_id'])) {
            $query->whereHas('invoice', fn ($q) => $q->where('customer_id', $filters['customer_id']));
        }
        $query->orderBy('due_date');
        $rows = $this->collect($query, $paginate, fn (InstallmentSchedule $row) => [
            'invoice' => $row->invoice->invoice_number,
            'customer' => $row->invoice->customer->displayName(),
            'sequence' => $row->sequence,
            'due_date' => $row->due_date->toDateString(),
            'amount' => (string) $row->amount,
            'paid' => (string) $row->paid_amount,
            'remaining' => $row->remaining(),
            'status' => $row->calculatedStatus(),
        ]);

        return $this->pack('installments', [
            ['key' => 'invoice'],
            ['key' => 'customer'],
            ['key' => 'sequence', 'format' => 'number'],
            ['key' => 'due_date', 'format' => 'date'],
            ['key' => 'amount', 'format' => 'money'],
            ['key' => 'paid', 'format' => 'money'],
            ['key' => 'remaining', 'format' => 'money'],
            ['key' => 'status', 'format' => 'status'],
        ], $rows, [
            ['key' => 'remaining', 'value' => Money::sum(collect($rows['data'])->pluck('remaining')), 'format' => 'money'],
        ]);
    }

    private function activity(array $filters, bool $paginate): array
    {
        $query = ActivityLog::query()->with('user');
        $this->between($query, 'created_at', $filters);
        if (! empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }
        $query->latest();
        $rows = $this->collect($query, $paginate, fn (ActivityLog $log) => [
            'when' => $log->created_at?->toDateTimeString(),
            'user' => $log->user?->name,
            'action' => $log->action,
            'description' => $log->description,
        ]);
        $byUser = ActivityLog::query();
        $this->between($byUser, 'created_at', $filters);
        $chartRows = $byUser->leftJoin('users', 'users.id', '=', 'activity_logs.user_id')
            ->selectRaw('COALESCE(users.name, ?) as name, COUNT(*) as total', [__('reports.system')])
            ->groupBy('name')
            ->orderByDesc('total')
            ->limit(12)
            ->get();

        return $this->pack('activity', [
            ['key' => 'when', 'format' => 'date'],
            ['key' => 'user'],
            ['key' => 'action'],
            ['key' => 'description'],
        ], $rows, [
            ['key' => 'count', 'value' => (string) $rows['total'], 'format' => 'number'],
        ], [
            'categories' => $chartRows->pluck('name')->all(),
            'series' => [['name' => 'activities', 'data' => $chartRows->pluck('total')->map(fn ($v) => (int) $v)->all()]],
        ]);
    }

    private function invoiced(array $filters): string
    {
        $query = Invoice::query()->open();
        $this->between($query, 'invoice_date', $filters);

        return Money::normalize($query->selectRaw('COALESCE(SUM(total), 0) as aggregate')->value('aggregate'));
    }

    private function outstanding(array $filters): string
    {
        $query = Invoice::query()->open()->where('balance', '>', 0);
        $this->between($query, 'invoice_date', $filters);

        return Money::normalize($query->selectRaw('COALESCE(SUM(balance), 0) as aggregate')->value('aggregate'));
    }

    private function between(Builder $query, string $column, array $filters): void
    {
        if (! empty($filters['date_from'])) {
            $query->whereDate($column, '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate($column, '<=', $filters['date_to']);
        }
    }

    private function group(array $filters): string
    {
        $group = $filters['group'] ?? 'month';

        return in_array($group, ['day', 'month', 'quarter', 'year'], true) ? $group : 'month';
    }

    private function groupExpression(string $column, string $group): string
    {
        return match ($group) {
            'day' => "DATE($column)",
            'quarter' => "CONCAT(YEAR($column), '-Q', QUARTER($column))",
            'year' => "YEAR($column)",
            default => "DATE_FORMAT($column, '%Y-%m')",
        };
    }

    private function collect(Builder $query, bool $paginate, callable $map): array
    {
        if (! $paginate) {
            $items = $query->limit(20000)->get()->map($map)->values()->all();

            return ['data' => $items, 'total' => count($items), 'links' => []];
        }

        $page = $query->paginate(25)->withQueryString();

        return [
            'data' => $page->getCollection()->map($map)->values()->all(),
            'total' => $page->total(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'links' => $page->linkCollection()->map(fn ($link) => [
                'url' => $link['url'],
                'label' => strip_tags($link['label']),
                'active' => $link['active'],
            ])->all(),
        ];
    }

    private function staticRows(array $rows): array
    {
        return ['data' => $rows, 'total' => count($rows), 'links' => []];
    }

    private function pack(string $kind, array $columns, array $rows, array $summary = [], array $chart = []): array
    {
        return [
            'kind' => $kind,
            'columns' => $columns,
            'rows' => $rows,
            'summary' => $summary,
            'chart' => $chart ?: ['categories' => [], 'series' => []],
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubscriptionRequest;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Services\SubscriptionService;
use App\Support\Pages;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Subscription::class);
        $subscriptions = Subscription::query()
            ->with(['customer', 'plan'])
            ->when($request->input('status'), fn ($query, $status) => $query->withState($status))
            ->when($request->input('plan_id'), fn ($query, $plan) => $query->where('plan_id', $plan))
            ->when($request->input('cycle'), fn ($query, $cycle) => $query->where('billing_cycle', $cycle))
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->whereHas('customer', fn ($customers) => $customers->search($request->string('q')->toString()));
            })
            ->latest('start_date')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Subscriptions/Index', [
            'filters' => $request->only(['q', 'status', 'plan_id', 'cycle']),
            'plans' => $this->planOptions(),
            'subscriptions' => Pages::map($subscriptions, fn (Subscription $subscription) => $this->card($subscription)),
        ]);
    }

    public function calendar(Request $request)
    {
        $this->authorize('viewAny', Subscription::class);
        $month = Carbon::parse($request->input('month', now()->startOfMonth()->toDateString()))->startOfMonth();
        $events = Subscription::query()
            ->with(['customer', 'plan'])
            ->open()
            ->whereDate('end_date', '>=', $month->toDateString())
            ->whereDate('end_date', '<=', $month->copy()->endOfMonth()->toDateString())
            ->orderBy('end_date')
            ->get()
            ->map(fn (Subscription $subscription) => $this->card($subscription));

        return Inertia::render('Subscriptions/Calendar', [
            'month' => $month->toDateString(),
            'events' => $events,
        ]);
    }

    public function create()
    {
        $this->authorize('create', Subscription::class);

        return Inertia::render('Subscriptions/Form', [
            'plans' => $this->planOptions(),
            'subscription' => null,
        ]);
    }

    public function preview(Request $request, SubscriptionService $service)
    {
        abort_unless($request->user()->hasPermission('subscriptions.create') || $request->user()->hasPermission('subscriptions.renew'), 403);
        $data = $request->validate([
            'plan_id' => ['required', 'exists:subscription_plans,id'],
            'billing_cycle' => ['required', 'in:monthly,quarterly,yearly'],
            'start_date' => ['required', 'date'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
        ]);

        return $service->preview($data['plan_id'], $data['billing_cycle'], $data['start_date'], $data['price'] ?? null, $data['discount'] ?? null);
    }

    public function store(SubscriptionRequest $request, SubscriptionService $service)
    {
        $subscription = $service->create($request->validated(), $request->user());

        return redirect()->route('subscriptions.show', $subscription)->with('success', __('subscriptions.saved'));
    }

    public function show(Subscription $subscription)
    {
        $this->authorize('view', $subscription);
        $subscription->load(['customer', 'plan', 'creator', 'renewedFrom.plan', 'successors.plan', 'renewals.performer', 'invoices']);
        $history = collect([$subscription]);
        $cursor = $subscription->renewedFrom;
        while ($cursor) {
            $cursor->loadMissing('plan');
            $history->push($cursor);
            $cursor = $cursor->renewedFrom;
        }

        return Inertia::render('Subscriptions/Show', [
            'subscription' => $this->card($subscription),
            'plans' => $this->planOptions(),
            'history' => $history->map(fn (Subscription $item) => $this->card($item))->values(),
            'renewals' => $subscription->renewals->map(fn ($renewal) => [
                'id' => $renewal->id,
                'change_type' => $renewal->change_type,
                'timing' => $renewal->timing,
                'mode' => $renewal->renewal_mode,
                'start_date' => $renewal->new_start_date->toDateString(),
                'end_date' => $renewal->new_end_date->toDateString(),
                'total' => (string) $renewal->total,
                'performer' => $renewal->performer?->name,
            ]),
            'invoices' => $subscription->invoices->map(fn ($invoice) => app(InvoiceController::class)->card($invoice))->values(),
        ]);
    }

    public function change(SubscriptionRequest $request, Subscription $subscription, SubscriptionService $service)
    {
        $this->authorize('renew', $subscription);
        $created = $service->change($subscription, $request->validated(), $request->user());

        return redirect()->route('subscriptions.show', $created)->with('success', __('subscriptions.saved'));
    }

    public function cancel(Request $request, Subscription $subscription, SubscriptionService $service)
    {
        $this->authorize('cancel', $subscription);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $service->cancel($subscription, $data['reason'], $request->user());

        return back()->with('success', __('subscriptions.cancelled'));
    }

    public function access(Request $request, Subscription $subscription, SubscriptionService $service)
    {
        $this->authorize('update', $subscription);
        $data = $request->validate(['enabled' => ['required', 'boolean']]);
        $service->setSoftwareAccess($subscription, $data['enabled'], $request->user());

        return back()->with('success', __('subscriptions.saved'));
    }

    public function card(Subscription $subscription): array
    {
        $subscription->loadMissing(['customer', 'plan']);

        return [
            'id' => $subscription->id,
            'customer_id' => $subscription->customer_id,
            'customer' => $subscription->customer?->displayName(),
            'plan_id' => $subscription->plan_id,
            'plan' => $subscription->plan?->name(),
            'billing_cycle' => $subscription->billing_cycle,
            'list_price' => (string) $subscription->list_price,
            'price' => (string) $subscription->price,
            'discount' => (string) $subscription->discount,
            'total' => (string) $subscription->total,
            'start_date' => $subscription->start_date?->toDateString(),
            'end_date' => $subscription->end_date?->toDateString(),
            'original_end_date' => $subscription->original_end_date?->toDateString(),
            'remaining_days' => $subscription->remainingDays(),
            'status' => $subscription->calculatedStatus(),
            'change_type' => $subscription->change_type,
            'software_access_enabled' => $subscription->software_access_enabled,
            'cancelled_at' => $subscription->cancelled_at?->toDateString(),
            'cancellation_reason' => $subscription->cancellation_reason,
            'notes' => $subscription->notes,
            'renewed_from_id' => $subscription->renewed_from_id,
        ];
    }

    private function planOptions()
    {
        return SubscriptionPlan::query()
            ->with('currentPrices')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (SubscriptionPlan $plan) => [
                'id' => $plan->id,
                'name' => $plan->name(),
                'prices' => $plan->currentPrices->mapWithKeys(fn ($price) => [$price->billing_cycle => (string) $price->price]),
            ]);
    }
}

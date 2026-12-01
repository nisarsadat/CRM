<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPlan;
use App\Services\PlanService;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PlanController extends Controller
{
    public function index()
    {
        abort_unless(request()->user()->hasPermission('plans.view'), 403);

        return Inertia::render('Plans/Index', [
            'plans' => SubscriptionPlan::query()->with('currentPrices')->orderBy('sort_order')->get()->map(fn (SubscriptionPlan $plan) => $this->payload($plan)),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->hasPermission('plans.manage'), 403);
        $data = $this->validated($request);
        $plan = SubscriptionPlan::query()->create($data + [
            'slug' => Str::slug($data['name_en']).'-'.Str::lower(Str::random(4)),
        ]);
        foreach (['monthly', 'quarterly', 'yearly'] as $cycle) {
            app(PlanService::class)->setPrice($plan, $cycle, $request->input('prices.'.$cycle, 0), $request->user());
        }
        ActivityLogger::log('plan.created', __('activity.plan_created', ['plan' => $plan->name()]), $plan);

        return back()->with('success', __('plans.saved'));
    }

    public function update(Request $request, SubscriptionPlan $plan, PlanService $prices)
    {
        abort_unless($request->user()->hasPermission('plans.manage'), 403);
        $plan->update($this->validated($request, $plan));
        foreach (['monthly', 'quarterly', 'yearly'] as $cycle) {
            $prices->setPrice($plan, $cycle, $request->input('prices.'.$cycle, 0), $request->user());
        }
        ActivityLogger::log('plan.updated', __('activity.plan_updated', ['plan' => $plan->name()]), $plan);

        return back()->with('success', __('plans.saved'));
    }

    private function validated(Request $request, ?SubscriptionPlan $plan = null): array
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:120'],
            'name_fa' => ['nullable', 'string', 'max:120'],
            'name_ps' => ['nullable', 'string', 'max:120'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'description_fa' => ['nullable', 'string', 'max:2000'],
            'description_ps' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'features' => ['nullable', 'array', 'max:20'],
            'features.*.en' => ['nullable', 'string', 'max:255'],
            'features.*.fa' => ['nullable', 'string', 'max:255'],
            'features.*.ps' => ['nullable', 'string', 'max:255'],
            'prices.monthly' => ['required', 'numeric', 'min:0'],
            'prices.quarterly' => ['required', 'numeric', 'min:0'],
            'prices.yearly' => ['required', 'numeric', 'min:0'],
            'slug' => ['nullable', 'string', 'max:80', Rule::unique('subscription_plans', 'slug')->ignore($plan?->id)],
        ]);
        unset($data['prices'], $data['slug']);
        $data['features'] = collect($data['features'] ?? [])->filter(fn ($feature) => filled($feature['en'] ?? null) || filled($feature['fa'] ?? null) || filled($feature['ps'] ?? null))->values()->all();

        return $data;
    }

    private function payload(SubscriptionPlan $plan): array
    {
        return [
            'id' => $plan->id,
            'slug' => $plan->slug,
            'name' => $plan->name(),
            'description' => $plan->description(),
            'features_text' => $plan->featureList(),
            'name_en' => $plan->name_en,
            'name_fa' => $plan->name_fa,
            'name_ps' => $plan->name_ps,
            'description_en' => $plan->description_en,
            'description_fa' => $plan->description_fa,
            'description_ps' => $plan->description_ps,
            'features' => $plan->features ?? [],
            'is_active' => $plan->is_active,
            'sort_order' => $plan->sort_order,
            'prices' => [
                'monthly' => (string) ($plan->priceFor('monthly')->price ?? '0.00'),
                'quarterly' => (string) ($plan->priceFor('quarterly')->price ?? '0.00'),
                'yearly' => (string) ($plan->priceFor('yearly')->price ?? '0.00'),
            ],
        ];
    }
}

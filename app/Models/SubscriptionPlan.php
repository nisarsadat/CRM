<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\App;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'slug',
        'name_en',
        'name_fa',
        'name_ps',
        'description_en',
        'description_fa',
        'description_ps',
        'features',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function prices(): HasMany
    {
        return $this->hasMany(PlanPrice::class, 'plan_id');
    }

    public function currentPrices(): HasMany
    {
        return $this->prices()->where('is_current', true);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }

    public function name(?string $locale = null): string
    {
        return $this->translated('name', $locale);
    }

    public function description(?string $locale = null): string
    {
        return $this->translated('description', $locale);
    }

    public function featureList(?string $locale = null): array
    {
        $locale = $locale ?: App::getLocale();

        return collect($this->features ?? [])
            ->map(function ($feature) use ($locale) {
                if (is_string($feature)) {
                    return $feature;
                }

                $text = trim((string) ($feature[$locale] ?? ''));

                return $text !== '' ? $text : trim((string) ($feature['en'] ?? ''));
            })
            ->filter()
            ->values()
            ->all();
    }

    public function priceFor(string $cycle): ?PlanPrice
    {
        if ($this->relationLoaded('currentPrices')) {
            return $this->currentPrices->firstWhere('billing_cycle', $cycle);
        }

        return $this->currentPrices()->where('billing_cycle', $cycle)->first();
    }

    private function translated(string $field, ?string $locale): string
    {
        $locale = $locale ?: App::getLocale();
        $localized = trim((string) $this->getAttribute($field.'_'.$locale));

        if ($localized !== '') {
            return $localized;
        }

        return (string) $this->getAttribute($field.'_en');
    }
}

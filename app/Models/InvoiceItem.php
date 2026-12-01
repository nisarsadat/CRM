<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id',
        'description',
        'description_locked',
        'quantity',
        'unit_price',
        'line_discount',
        'line_total',
        'plan_id',
        'billing_cycle',
        'period_start',
        'period_end',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'description_locked' => 'boolean',
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'line_discount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'period_start' => 'date',
            'period_end' => 'date',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function displayDescription(?string $locale = null): string
    {
        if ($this->description_locked || ! $this->plan_id) {
            return $this->description;
        }

        $locale = $locale ?: app()->getLocale();
        $plan = $this->plan;
        $previous = app()->getLocale();
        app()->setLocale($locale);

        $description = __('invoices.line.subscription', [
            'plan' => $plan?->name($locale) ?? '',
            'cycle' => __('subscriptions.cycles.'.$this->billing_cycle),
            'start' => optional($this->period_start)->toDateString(),
            'end' => optional($this->period_end)->toDateString(),
        ]);

        app()->setLocale($previous);

        return $description;
    }
}

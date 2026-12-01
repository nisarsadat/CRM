<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Money;
use App\Support\SettingsStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Subscription extends Model
{
    use Auditable;

    protected $fillable = [
        'customer_id',
        'plan_id',
        'plan_price_id',
        'billing_cycle',
        'list_price',
        'price',
        'discount',
        'total',
        'currency',
        'start_date',
        'end_date',
        'original_end_date',
        'status',
        'change_type',
        'software_access_enabled',
        'cancelled_at',
        'cancellation_reason',
        'cancelled_by',
        'renewed_from_id',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'list_price' => 'decimal:2',
            'price' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
            'original_end_date' => 'date',
            'software_access_enabled' => 'boolean',
            'cancelled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function planPrice(): BelongsTo
    {
        return $this->belongsTo(PlanPrice::class, 'plan_price_id');
    }

    public function renewedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'renewed_from_id');
    }

    public function successors(): HasMany
    {
        return $this->hasMany(self::class, 'renewed_from_id');
    }

    public function renewals(): HasMany
    {
        return $this->hasMany(SubscriptionRenewal::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function endDateFor(Carbon $start, string $cycle): Carbon
    {
        $months = match ($cycle) {
            'monthly' => 1,
            'quarterly' => 3,
            'yearly' => 12,
            default => throw new \InvalidArgumentException('Unknown billing cycle.'),
        };

        return $start->copy()->startOfDay()->addMonthsNoOverflow($months)->subDay();
    }

    public function calculatedStatus(?Carbon $today = null, ?int $soonDays = null): string
    {
        if ($this->cancelled_at) {
            return 'cancelled';
        }

        $today = ($today ?: Carbon::today())->copy()->startOfDay();
        $start = $this->start_date->copy()->startOfDay();
        $end = $this->end_date->copy()->startOfDay();
        $soonDays = $soonDays ?? SettingsStore::expiringSoonDays();

        if ($start->gt($today)) {
            return 'pending';
        }

        if ($end->lt($today)) {
            return 'expired';
        }

        if ($end->lte($today->copy()->addDays($soonDays))) {
            return 'expiring_soon';
        }

        return 'active';
    }

    public function remainingDays(?Carbon $today = null): int
    {
        if ($this->cancelled_at) {
            return 0;
        }

        $today = ($today ?: Carbon::today())->copy()->startOfDay();
        $end = $this->end_date->copy()->startOfDay();

        if ($end->lt($today)) {
            return 0;
        }

        return (int) round($today->diffInDays($end));
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('cancelled_at');
    }

    public function scopeCovering(Builder $query, string $date): Builder
    {
        return $query->open()
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date);
    }

    public function scopeWithState(Builder $query, string $state): Builder
    {
        $today = Carbon::today()->toDateString();
        $soon = Carbon::today()->addDays(SettingsStore::expiringSoonDays())->toDateString();

        return match ($state) {
            'cancelled' => $query->whereNotNull('cancelled_at'),
            'pending' => $query->open()->whereDate('start_date', '>', $today),
            'expired' => $query->open()->whereDate('end_date', '<', $today),
            'expiring_soon' => $query->covering($today)->whereDate('end_date', '<=', $soon),
            'active' => $query->covering($today)->whereDate('end_date', '>', $soon),
            default => $query,
        };
    }

    public function overlaps(Carbon $start, Carbon $end, ?int $ignoreId = null): bool
    {
        return static::query()
            ->open()
            ->where('customer_id', $this->customer_id)
            ->when($ignoreId, fn (Builder $query) => $query->where('id', '!=', $ignoreId))
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->exists();
    }

    public function syncStoredStatus(): void
    {
        $status = $this->calculatedStatus();

        if ($this->status !== $status) {
            $this->forceFill(['status' => $status])->saveQuietly();
        }
    }

    public function totalsAreConsistent(): bool
    {
        return Money::cmp(Money::sub($this->price, $this->discount), $this->total) === 0;
    }
}

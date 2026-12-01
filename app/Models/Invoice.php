<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Invoice extends Model
{
    use Auditable;

    protected $fillable = [
        'invoice_number',
        'customer_id',
        'subscription_id',
        'status',
        'invoice_date',
        'due_date',
        'currency',
        'subtotal',
        'discount',
        'adjustment_total',
        'total',
        'paid_amount',
        'balance',
        'locale',
        'notes',
        'terms',
        'bill_to_name',
        'bill_to_company',
        'bill_to_email',
        'bill_to_phone',
        'bill_to_address',
        'issued_at',
        'issued_by',
        'cancelled_at',
        'cancellation_reason',
        'cancelled_by',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'adjustment_total' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance' => 'decimal:2',
            'issued_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(InvoiceAdjustment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(InstallmentSchedule::class)->orderBy('sequence');
    }

    public function isDraft(): bool
    {
        return $this->issued_at === null && $this->cancelled_at === null;
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function isEditable(): bool
    {
        return $this->isDraft();
    }

    public function calculatedStatus(?Carbon $today = null): string
    {
        if ($this->cancelled_at) {
            return 'cancelled';
        }

        if ($this->issued_at === null) {
            return 'draft';
        }

        $today = ($today ?: Carbon::today())->copy()->startOfDay();

        if (Money::cmp($this->balance, '0') <= 0) {
            return 'paid';
        }

        if ($this->due_date->copy()->startOfDay()->lt($today)) {
            return 'overdue';
        }

        if (Money::cmp($this->paid_amount, '0') === 1) {
            return 'partially_paid';
        }

        return 'issued';
    }

    public function syncStoredStatus(): void
    {
        $status = $this->calculatedStatus();

        if ($this->status !== $status) {
            $this->forceFill(['status' => $status])->saveQuietly();
        }
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotNull('issued_at')->whereNull('cancelled_at');
    }

    public function scopePaymentState(Builder $query, string $state): Builder
    {
        $today = Carbon::today()->toDateString();

        return match ($state) {
            'draft' => $query->whereNull('issued_at')->whereNull('cancelled_at'),
            'cancelled' => $query->whereNotNull('cancelled_at'),
            'paid' => $query->open()->where('balance', '<=', 0),
            'overdue' => $query->open()->where('balance', '>', 0)->whereDate('due_date', '<', $today),
            'partially_paid' => $query->open()->where('paid_amount', '>', 0)->where('balance', '>', 0)->whereDate('due_date', '>=', $today),
            'unpaid', 'issued' => $query->open()->where('paid_amount', '<=', 0)->where('balance', '>', 0)->whereDate('due_date', '>=', $today),
            default => $query,
        };
    }
}

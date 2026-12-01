<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class InstallmentSchedule extends Model
{
    protected $fillable = [
        'invoice_id',
        'sequence',
        'due_date',
        'amount',
        'paid_amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function remaining(): string
    {
        $remaining = Money::sub($this->amount, $this->paid_amount);

        return Money::cmp($remaining, '0') < 0 ? '0.00' : $remaining;
    }

    public function calculatedStatus(?Carbon $today = null): string
    {
        if (Money::cmp($this->paid_amount, $this->amount) >= 0) {
            return 'paid';
        }

        $today = ($today ?: Carbon::today())->copy()->startOfDay();

        if ($this->due_date->copy()->startOfDay()->lt($today)) {
            return 'overdue';
        }

        if (Money::cmp($this->paid_amount, '0') === 1) {
            return 'partial';
        }

        return 'pending';
    }
}

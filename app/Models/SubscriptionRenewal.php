<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionRenewal extends Model
{
    protected $fillable = [
        'subscription_id',
        'previous_subscription_id',
        'change_type',
        'renewal_mode',
        'timing',
        'previous_plan_id',
        'new_plan_id',
        'previous_end_date',
        'new_start_date',
        'new_end_date',
        'price',
        'discount',
        'total',
        'notes',
        'performed_by',
    ];

    protected function casts(): array
    {
        return [
            'previous_end_date' => 'date',
            'new_start_date' => 'date',
            'new_end_date' => 'date',
            'price' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function previousSubscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'previous_subscription_id');
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmNotification extends Model
{
    protected $table = 'notifications';

    protected $fillable = [
        'user_id',
        'type',
        'params',
        'dedupe_key',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'params' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function present(): array
    {
        $params = $this->params ?? [];

        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => __('notifications.'.$this->type.'.title', $params),
            'body' => __('notifications.'.$this->type.'.body', $params),
            'href' => $this->href(),
            'read' => $this->read_at !== null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    public function href(): string
    {
        $params = $this->params ?? [];

        return match ($this->type) {
            'invoice_unpaid', 'invoice_overdue' => isset($params['invoice_id']) ? '/invoices/'.$params['invoice_id'] : '/invoices',
            'installment_upcoming', 'installment_overdue' => isset($params['invoice_id']) ? '/invoices/'.$params['invoice_id'] : '/installments',
            default => isset($params['subscription_id']) ? '/subscriptions/'.$params['subscription_id'] : '/subscriptions',
        };
    }
}

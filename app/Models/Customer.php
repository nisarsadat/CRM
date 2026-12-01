<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Customer extends Model
{
    use Auditable;

    protected $fillable = [
        'customer_code',
        'type',
        'full_name',
        'company_name',
        'phone',
        'whatsapp',
        'email',
        'country',
        'city',
        'address',
        'registered_at',
        'notes',
        'photo_path',
        'archived_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'registered_at' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CustomerDocument::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function displayName(): string
    {
        if ($this->type === 'corporate' && $this->company_name) {
            return $this->company_name;
        }

        return $this->full_name;
    }

    public function billingAddress(): string
    {
        return collect([$this->address, $this->city, $this->country])
            ->filter()
            ->implode(', ');
    }

    public function outstandingBalance(): string
    {
        $value = $this->invoices()
            ->whereNotNull('issued_at')
            ->whereNull('cancelled_at')
            ->selectRaw('COALESCE(SUM(balance), 0) as aggregate')
            ->value('aggregate');

        return Money::normalize($value ?? '0');
    }

    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(function (Builder $inner) use ($like) {
            $inner->where('full_name', 'like', $like)
                ->orWhere('company_name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('whatsapp', 'like', $like)
                ->orWhere('customer_code', 'like', $like)
                ->orWhere('city', 'like', $like)
                ->orWhere('country', 'like', $like);
        });
    }

    public function scopeSubscriptionState(Builder $query, ?string $state): Builder
    {
        if (! $state || $state === 'all') {
            return $query;
        }

        $today = Carbon::today()->toDateString();
        $soon = Carbon::today()->addDays(\App\Support\SettingsStore::expiringSoonDays())->toDateString();

        return match ($state) {
            'archived' => $query->whereNotNull('archived_at'),
            'active' => $query->whereHas('subscriptions', fn (Builder $q) => $q->covering($today)),
            'expiring' => $query->whereHas('subscriptions', fn (Builder $q) => $q->covering($today)->whereDate('end_date', '<=', $soon))
                ->whereDoesntHave('subscriptions', fn (Builder $q) => $q->covering($today)->whereDate('end_date', '>', $soon)),
            'new' => $query->whereDate('registered_at', '>=', Carbon::today()->startOfMonth()->toDateString()),
            'pending' => $query->whereHas('subscriptions', fn (Builder $q) => $q->open()->whereDate('start_date', '>', $today)),
            'expired' => $query->whereDoesntHave('subscriptions', fn (Builder $q) => $q->open()->whereDate('end_date', '>=', $today))
                ->whereHas('subscriptions', fn (Builder $q) => $q->open()->whereDate('end_date', '<', $today)),
            'none' => $query->whereDoesntHave('subscriptions'),
            default => $query,
        };
    }
}

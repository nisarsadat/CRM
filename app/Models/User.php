<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'locale',
        'theme',
        'is_active',
        'custom_permissions',
        'role_id',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'custom_permissions' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    public function loginHistories(): HasMany
    {
        return $this->hasMany(LoginHistory::class);
    }

    public function isAdministrator(): bool
    {
        $this->loadMissing('role');

        return $this->is_active && $this->role?->slug === 'administrator';
    }

    public function effectivePermissionSlugs(): array
    {
        if ($this->isAdministrator()) {
            return ['*'];
        }

        $this->loadMissing(['role.permissions', 'permissions']);

        $permissions = $this->custom_permissions
            ? $this->permissions
            : ($this->role?->permissions ?? collect());

        return $permissions->pluck('slug')->unique()->values()->all();
    }

    public function hasPermission(string $slug): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isAdministrator()) {
            return true;
        }

        return in_array($slug, $this->effectivePermissionSlugs(), true);
    }
}

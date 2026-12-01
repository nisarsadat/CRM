<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SettingsStore
{
    public static function all(): array
    {
        try {
            if (! Schema::hasTable('settings')) {
                return [];
            }
        } catch (Throwable) {
            return [];
        }

        return Cache::remember('crm.settings', 300, function () {
            return Setting::query()->get()->mapWithKeys(function (Setting $setting) {
                return [$setting->key => $setting->value];
            })->all();
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function set(string $key, mixed $value, string $group = 'general'): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group],
        );

        self::flush();
    }

    public static function setMany(array $values, string $group = 'general'): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => $group],
            );
        }

        self::flush();
    }

    public static function flush(): void
    {
        Cache::forget('crm.settings');
    }

    public static function expiringSoonDays(): int
    {
        return max(1, (int) self::get('expiring_soon_days', 30));
    }

    public static function notificationIntervals(): array
    {
        $intervals = self::get('notification_intervals', [30, 15, 7, 3, 1]);

        if (! is_array($intervals)) {
            return [30, 15, 7, 3, 1];
        }

        return collect($intervals)
            ->map(fn ($day) => (int) $day)
            ->filter(fn ($day) => $day >= 0 && $day <= 365)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }
}

<?php

namespace App\Providers;

use App\Models\User;
use App\Support\SettingsStore;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->applyTimezone();

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        RateLimiter::for('login', function (Request $request) {
            $email = strtolower((string) $request->input('email'));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        Gate::before(function (?User $user, string $ability) {
            return $user?->isAdministrator() ? true : null;
        });

        Event::listen(Login::class, function (Login $event): void {
            $user = $event->user;
            if (! $user instanceof User) {
                return;
            }
            $user->forceFill(['last_login_at' => now()])->save();
            \App\Models\LoginHistory::query()->create([
                'user_id' => $user->id,
                'email' => $user->email,
                'successful' => true,
                'ip_address' => request()->ip(),
                'user_agent' => substr((string) request()->userAgent(), 0, 1000),
                'created_at' => now(),
            ]);
        });

        Event::listen(Failed::class, function (Failed $event): void {
            \App\Models\LoginHistory::query()->create([
                'user_id' => $event->user?->id,
                'email' => (string) ($event->credentials['email'] ?? ''),
                'successful' => false,
                'ip_address' => request()->ip(),
                'user_agent' => substr((string) request()->userAgent(), 0, 1000),
                'created_at' => now(),
            ]);
        });
    }

    private function applyTimezone(): void
    {
        try {
            if (! Schema::hasTable('settings')) {
                return;
            }

            $timezone = SettingsStore::get('timezone', config('app.timezone'));

            if (is_string($timezone) && in_array($timezone, timezone_identifiers_list(), true)) {
                config(['app.timezone' => $timezone]);
                date_default_timezone_set($timezone);
            }
        } catch (\Throwable) {
            // The database is not available while the application is being installed.
        }
    }
}

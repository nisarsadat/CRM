<?php

namespace App\Http\Middleware;

use App\Models\CrmNotification;
use App\Support\SettingsStore;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();
        $locale = app()->getLocale();
        $path = lang_path($locale.'.json');
        $messages = is_file($path) ? json_decode(file_get_contents($path), true) : [];

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'locale' => $user->locale,
                    'theme' => $user->theme,
                    'role' => $user->role?->name,
                    'role_slug' => $user->role?->slug,
                    'permissions' => $user->effectivePermissionSlugs(),
                ] : null,
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'i18n' => [
                'locale' => $locale,
                'dir' => in_array($locale, config('crm.rtl_locales'), true) ? 'rtl' : 'ltr',
                'messages' => $messages ?: [],
            ],
            'company' => [
                'name' => SettingsStore::get('company_name', config('app.name')),
                'logo' => SettingsStore::get('company_logo') ? route('company.logo') : null,
            ],
            'settings' => [
                'currency' => config('crm.currency'),
                'date_format' => SettingsStore::get('date_format', 'Y-m-d'),
                'timezone' => config('app.timezone'),
            ],
            'notifications' => $user ? [
                'unread' => CrmNotification::query()->where('user_id', $user->id)->whereNull('read_at')->count(),
                'recent' => CrmNotification::query()->where('user_id', $user->id)->latest()->limit(6)->get()->map->present()->values()->all(),
            ] : ['unread' => 0, 'recent' => []],
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\PaymentMethod;
use App\Support\ActivityLogger;
use App\Support\SettingsStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class SettingController extends Controller
{
    public function edit()
    {
        abort_unless(request()->user()->hasPermission('settings.manage'), 403);

        return Inertia::render('Settings/Index', [
            'settings' => [
                'company_name' => SettingsStore::get('company_name', ''),
                'company_email' => SettingsStore::get('company_email', ''),
                'company_phone' => SettingsStore::get('company_phone', ''),
                'company_website' => SettingsStore::get('company_website', ''),
                'company_address' => SettingsStore::get('company_address', ''),
                'signatory_name' => SettingsStore::get('signatory_name', ''),
                'invoice_prefix' => SettingsStore::get('invoice_prefix', 'INV'),
                'receipt_prefix' => SettingsStore::get('receipt_prefix', 'RCPT'),
                'customer_prefix' => SettingsStore::get('customer_prefix', 'CUS'),
                'number_padding' => SettingsStore::get('number_padding', 6),
                'invoice_due_days' => SettingsStore::get('invoice_due_days', 7),
                'invoice_terms' => SettingsStore::get('invoice_terms', ''),
                'expiring_soon_days' => SettingsStore::get('expiring_soon_days', 30),
                'notification_intervals' => implode(',', SettingsStore::notificationIntervals()),
                'installment_reminder_days' => SettingsStore::get('installment_reminder_days', 3),
                'timezone' => SettingsStore::get('timezone', 'UTC'),
                'date_format' => SettingsStore::get('date_format', 'Y-m-d'),
                'financial_year_start_month' => SettingsStore::get('financial_year_start_month', 1),
                'default_language' => SettingsStore::get('default_language', 'en'),
                'backup_enabled' => (bool) SettingsStore::get('backup_enabled', false),
                'backup_time' => SettingsStore::get('backup_time', '02:00'),
                'auto_generate_invoice' => (bool) SettingsStore::get('auto_generate_invoice', true),
                'has_logo' => (bool) SettingsStore::get('company_logo'),
                'has_signature' => (bool) SettingsStore::get('signature_path'),
            ],
            'timezones' => timezone_identifiers_list(),
            'methods' => PaymentMethod::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request)
    {
        abort_unless($request->user()->hasPermission('settings.manage'), 403);
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:160'],
            'company_email' => ['nullable', 'email', 'max:160'],
            'company_phone' => ['nullable', 'string', 'max:40'],
            'company_website' => ['nullable', 'string', 'max:160'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'signatory_name' => ['nullable', 'string', 'max:160'],
            'invoice_prefix' => ['required', 'string', 'max:12'],
            'receipt_prefix' => ['required', 'string', 'max:12'],
            'customer_prefix' => ['required', 'string', 'max:12'],
            'number_padding' => ['required', 'integer', 'min:3', 'max:10'],
            'invoice_due_days' => ['required', 'integer', 'min:0', 'max:365'],
            'invoice_terms' => ['nullable', 'string', 'max:5000'],
            'expiring_soon_days' => ['required', 'integer', 'min:1', 'max:180'],
            'notification_intervals' => ['required', 'string', 'max:80'],
            'installment_reminder_days' => ['required', 'integer', 'min:1', 'max:60'],
            'timezone' => ['required', 'timezone'],
            'date_format' => ['required', 'in:Y-m-d,d/m/Y,m/d/Y'],
            'financial_year_start_month' => ['required', 'integer', 'min:1', 'max:12'],
            'default_language' => ['required', 'in:en,fa,ps'],
            'backup_enabled' => ['required', 'boolean'],
            'backup_time' => ['required', 'date_format:H:i'],
            'auto_generate_invoice' => ['required', 'boolean'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'signature' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $intervals = collect(explode(',', $data['notification_intervals']))
            ->map(fn ($day) => (int) trim($day))
            ->filter(fn ($day) => $day >= 0 && $day <= 365)
            ->unique()
            ->values()
            ->all();
        $data['notification_intervals'] = $intervals === [] ? [30, 15, 7, 3, 1] : $intervals;
        unset($data['logo'], $data['signature']);

        if ($request->hasFile('logo')) {
            $data['company_logo'] = $request->file('logo')->store('settings', 'local');
        }
        if ($request->hasFile('signature')) {
            $data['signature_path'] = $request->file('signature')->store('settings', 'local');
        }

        SettingsStore::setMany($data);
        config(['app.timezone' => $data['timezone']]);
        date_default_timezone_set($data['timezone']);
        ActivityLogger::log('settings.updated', __('activity.settings_updated'));

        return back()->with('success', __('settings.saved'));
    }

    public function storeMethod(Request $request)
    {
        abort_unless($request->user()->hasPermission('settings.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'is_active' => ['required', 'boolean'],
        ]);
        PaymentMethod::query()->create([
            'name' => $data['name'],
            'code' => Str::slug($data['name']).'-'.Str::lower(Str::random(4)),
            'is_active' => $data['is_active'],
            'is_system' => false,
            'sort_order' => PaymentMethod::query()->max('sort_order') + 1,
        ]);

        return back()->with('success', __('settings.saved'));
    }

    public function updateMethod(Request $request, PaymentMethod $method)
    {
        abort_unless($request->user()->hasPermission('settings.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'is_active' => ['required', 'boolean'],
        ]);
        $method->update($data);

        return back()->with('success', __('settings.saved'));
    }
}

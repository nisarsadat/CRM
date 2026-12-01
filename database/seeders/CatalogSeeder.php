<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use App\Models\Permission;
use App\Models\PlanPrice;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Support\PermissionCatalog;
use App\Support\SettingsStore;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = collect();

        foreach (PermissionCatalog::all() as $group => $slugs) {
            foreach ($slugs as $slug) {
                $permissions->push(Permission::query()->updateOrCreate(
                    ['slug' => $slug],
                    ['group' => $group],
                ));
            }
        }

        $admin = Role::query()->updateOrCreate(
            ['slug' => 'administrator'],
            ['name' => 'Administrator', 'description' => 'Full system access', 'is_system' => true],
        );
        $admin->permissions()->sync($permissions->pluck('id'));

        $employee = Role::query()->updateOrCreate(
            ['slug' => 'employee'],
            ['name' => 'Employee', 'description' => 'Operational access assigned by an administrator', 'is_system' => true],
        );
        $employee->permissions()->sync(
            $permissions->whereIn('slug', PermissionCatalog::employeeDefaults())->pluck('id')
        );

        $password = env('ADMIN_PASSWORD');

        if (! $password) {
            $password = app()->environment('local') ? 'password' : Str::password(20);
            if (! app()->environment('local') && $this->command) {
                $this->command->warn('Generated administrator password: '.$password);
            }
        }

        User::query()->updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@example.com')],
            [
                'name' => env('ADMIN_NAME', 'Administrator'),
                'password' => $password,
                'role_id' => $admin->id,
                'locale' => 'en',
                'theme' => 'system',
                'is_active' => true,
                'custom_permissions' => false,
                'email_verified_at' => now(),
            ],
        );

        if (app()->environment('local')) {
            User::query()->updateOrCreate(
                ['email' => 'employee@example.com'],
                [
                    'name' => 'Amina Rahimi',
                    'password' => $password,
                    'role_id' => $employee->id,
                    'locale' => 'fa',
                    'theme' => 'system',
                    'is_active' => true,
                    'custom_permissions' => false,
                    'email_verified_at' => now(),
                ],
            );
        }

        foreach ([
            ['cash', 'Cash', 1],
            ['bank_transfer', 'Bank transfer', 2],
            ['card', 'Card', 3],
            ['other', 'Other', 4],
        ] as [$code, $name, $order]) {
            PaymentMethod::query()->updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'is_active' => true, 'is_system' => true, 'sort_order' => $order],
            );
        }

        $plans = [
            [
                'slug' => 'enterprise',
                'sort_order' => 30,
                'name_en' => 'Enterprise',
                'name_fa' => 'تصدی',
                'name_ps' => 'انټرپرایز',
                'description_en' => 'For organizations that need the full subscription and support package.',
                'description_fa' => 'برای سازمان‌هایی که بسته کامل اشتراک و پشتیبانی می‌خواهند.',
                'description_ps' => 'د هغو ادارو لپاره چې بشپړ ګډون او ملاتړ غواړي.',
                'features' => [
                    ['en' => 'Unlimited users', 'fa' => 'کاربران نامحدود', 'ps' => 'نامحدود کاروونکي'],
                    ['en' => 'Priority support', 'fa' => 'پشتیبانی اولویت‌دار', 'ps' => 'لومړیتوب ملاتړ'],
                    ['en' => 'Advanced reports', 'fa' => 'گزارش‌های پیشرفته', 'ps' => 'پرمختللي راپورونه'],
                ],
                'prices' => ['monthly' => '199.00', 'quarterly' => '549.00', 'yearly' => '1990.00'],
            ],
            [
                'slug' => 'business',
                'sort_order' => 20,
                'name_en' => 'Business',
                'name_fa' => 'تجارتی',
                'name_ps' => 'سوداګریز',
                'description_en' => 'For growing teams that bill monthly, quarterly, or yearly.',
                'description_fa' => 'برای تیم‌های در حال رشد با پرداخت ماهانه، ربع‌وار یا سالانه.',
                'description_ps' => 'د ودې ډلو لپاره چې میاشتنی، درې میاشتنی یا کلنی تادیه کوي.',
                'features' => [
                    ['en' => 'Team workspaces', 'fa' => 'فضای کاری تیمی', 'ps' => 'ډله‌یز کاري ځای'],
                    ['en' => 'Standard support', 'fa' => 'پشتیبانی معیاری', 'ps' => 'معیاري ملاتړ'],
                    ['en' => 'Invoice history', 'fa' => 'تاریخچه فاکتورها', 'ps' => 'د رسیدونو تاریخچه'],
                ],
                'prices' => ['monthly' => '99.00', 'quarterly' => '269.00', 'yearly' => '990.00'],
            ],
            [
                'slug' => 'normal',
                'sort_order' => 10,
                'name_en' => 'Normal',
                'name_fa' => 'عادی',
                'name_ps' => 'عادي',
                'description_en' => 'For individuals and small offices.',
                'description_fa' => 'برای اشخاص و دفترهای کوچک.',
                'description_ps' => 'د اشخاصو او وړو دفترونو لپاره.',
                'features' => [
                    ['en' => 'Single workspace', 'fa' => 'یک فضای کاری', 'ps' => 'یو کاري ځای'],
                    ['en' => 'Email support', 'fa' => 'پشتیبانی ایمیل', 'ps' => 'د برېښنالیک ملاتړ'],
                    ['en' => 'Core subscription tools', 'fa' => 'ابزارهای اصلی اشتراک', 'ps' => 'د ګډون اساسي وسایل'],
                ],
                'prices' => ['monthly' => '29.00', 'quarterly' => '79.00', 'yearly' => '290.00'],
            ],
        ];

        foreach ($plans as $data) {
            $prices = $data['prices'];
            unset($data['prices']);
            $plan = SubscriptionPlan::query()->updateOrCreate(['slug' => $data['slug']], $data + ['is_active' => true]);

            foreach ($prices as $cycle => $price) {
                PlanPrice::query()->updateOrCreate(
                    ['plan_id' => $plan->id, 'billing_cycle' => $cycle, 'is_current' => true],
                    [
                        'price' => $price,
                        'currency' => 'USD',
                        'effective_from' => now()->subYear(),
                        'effective_to' => null,
                    ],
                );
            }
        }

        SettingsStore::setMany([
            'company_name' => env('APP_NAME', 'CRM'),
            'company_email' => 'billing@example.com',
            'company_phone' => '+1 202 555 0148',
            'company_website' => '',
            'company_address' => 'Kabul, Afghanistan',
            'signatory_name' => 'Finance Office',
            'invoice_prefix' => 'INV',
            'receipt_prefix' => 'RCPT',
            'customer_prefix' => 'CUS',
            'number_padding' => 6,
            'invoice_due_days' => 7,
            'invoice_terms' => 'Payment is due in United States dollars. Please include the invoice number with the transfer. Subscription access is not suspended automatically when an invoice becomes overdue.',
            'expiring_soon_days' => 30,
            'notification_intervals' => [30, 15, 7, 3, 1],
            'installment_reminder_days' => 3,
            'timezone' => env('APP_TIMEZONE', 'UTC'),
            'date_format' => 'Y-m-d',
            'financial_year_start_month' => 1,
            'default_language' => 'en',
            'backup_enabled' => false,
            'backup_time' => '02:00',
            'auto_generate_invoice' => true,
        ], 'general');
    }
}

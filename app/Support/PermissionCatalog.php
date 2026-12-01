<?php

namespace App\Support;

class PermissionCatalog
{
    public static function all(): array
    {
        return [
            'dashboard' => ['dashboard.view'],
            'customers' => [
                'customers.view',
                'customers.create',
                'customers.update',
                'customers.archive',
                'customers.documents',
            ],
            'plans' => ['plans.view', 'plans.manage'],
            'subscriptions' => [
                'subscriptions.view',
                'subscriptions.create',
                'subscriptions.update',
                'subscriptions.renew',
                'subscriptions.cancel',
            ],
            'invoices' => [
                'invoices.view',
                'invoices.create',
                'invoices.update',
                'invoices.issue',
                'invoices.cancel',
                'invoices.credit',
            ],
            'payments' => [
                'payments.view',
                'payments.create',
                'payments.void',
            ],
            'installments' => ['installments.view', 'installments.manage'],
            'reports' => ['reports.view', 'reports.export'],
            'notifications' => ['notifications.view'],
            'users' => ['users.view', 'users.manage'],
            'roles' => ['roles.view', 'roles.manage'],
            'activity' => ['activity.view'],
            'settings' => ['settings.manage'],
            'backups' => ['backups.manage'],
        ];
    }

    public static function flat(): array
    {
        return array_merge(...array_values(self::all()));
    }

    public static function employeeDefaults(): array
    {
        return [
            'dashboard.view',
            'customers.view',
            'customers.create',
            'customers.update',
            'customers.documents',
            'plans.view',
            'subscriptions.view',
            'subscriptions.create',
            'subscriptions.renew',
            'invoices.view',
            'invoices.create',
            'payments.view',
            'payments.create',
            'installments.view',
            'reports.view',
            'notifications.view',
        ];
    }
}

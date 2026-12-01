<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CompanyAssetController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstallmentController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));
Route::post('locale', LocaleController::class)->name('locale.update');
Route::get('company/logo', [CompanyAssetController::class, 'logo'])->name('company.logo');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');
    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('dashboard', DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');
    Route::get('search', SearchController::class)->name('search');
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('profile/theme', [ProfileController::class, 'theme'])->name('profile.theme');
    Route::get('company/signature', [CompanyAssetController::class, 'signature'])->name('company.signature');

    Route::middleware('permission:customers.view')->group(function () {
        Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/options', [CustomerController::class, 'options'])->name('customers.options');
        Route::get('customers/create', [CustomerController::class, 'create'])->middleware('permission:customers.create')->name('customers.create');
        Route::post('customers', [CustomerController::class, 'store'])->middleware('permission:customers.create')->name('customers.store');
        Route::get('customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        Route::get('customers/{customer}/edit', [CustomerController::class, 'edit'])->middleware('permission:customers.update')->name('customers.edit');
        Route::put('customers/{customer}', [CustomerController::class, 'update'])->middleware('permission:customers.update')->name('customers.update');
        Route::post('customers/{customer}/archive', [CustomerController::class, 'archive'])->middleware('permission:customers.archive')->name('customers.archive');
        Route::get('customers/{customer}/photo', [CustomerController::class, 'photo'])->name('customers.photo');
        Route::post('customers/{customer}/documents', [CustomerController::class, 'storeDocument'])->middleware('permission:customers.documents')->name('customers.documents.store');
        Route::get('customers/{customer}/documents/{document}', [CustomerController::class, 'downloadDocument'])->name('customers.documents.download');
        Route::delete('customers/{customer}/documents/{document}', [CustomerController::class, 'destroyDocument'])->middleware('permission:customers.documents')->name('customers.documents.destroy');
    });

    Route::middleware('permission:plans.view')->group(function () {
        Route::get('plans', [PlanController::class, 'index'])->name('plans.index');
        Route::post('plans', [PlanController::class, 'store'])->middleware('permission:plans.manage')->name('plans.store');
        Route::put('plans/{plan}', [PlanController::class, 'update'])->middleware('permission:plans.manage')->name('plans.update');
    });

    Route::middleware('permission:subscriptions.view')->group(function () {
        Route::get('subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::get('subscriptions/calendar', [SubscriptionController::class, 'calendar'])->name('subscriptions.calendar');
        Route::get('subscriptions/create', [SubscriptionController::class, 'create'])->middleware('permission:subscriptions.create')->name('subscriptions.create');
        Route::post('subscriptions/preview', [SubscriptionController::class, 'preview'])->name('subscriptions.preview');
        Route::post('subscriptions', [SubscriptionController::class, 'store'])->middleware('permission:subscriptions.create')->name('subscriptions.store');
        Route::get('subscriptions/{subscription}', [SubscriptionController::class, 'show'])->name('subscriptions.show');
        Route::post('subscriptions/{subscription}/change', [SubscriptionController::class, 'change'])->middleware('permission:subscriptions.renew')->name('subscriptions.change');
        Route::post('subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel'])->middleware('permission:subscriptions.cancel')->name('subscriptions.cancel');
        Route::post('subscriptions/{subscription}/access', [SubscriptionController::class, 'access'])->middleware('permission:subscriptions.update')->name('subscriptions.access');
    });

    Route::middleware('permission:invoices.view')->group(function () {
        Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/options', [InvoiceController::class, 'options'])->name('invoices.options');
        Route::get('invoices/create', [InvoiceController::class, 'create'])->middleware('permission:invoices.create')->name('invoices.create');
        Route::post('invoices', [InvoiceController::class, 'store'])->middleware('permission:invoices.create')->name('invoices.store');
        Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoices.edit');
        Route::put('invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
        Route::post('invoices/{invoice}/issue', [InvoiceController::class, 'issue'])->middleware('permission:invoices.issue')->name('invoices.issue');
        Route::post('invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->middleware('permission:invoices.cancel')->name('invoices.cancel');
        Route::post('invoices/{invoice}/credit', [InvoiceController::class, 'credit'])->middleware('permission:invoices.credit')->name('invoices.credit');
        Route::post('invoices/{invoice}/schedule', [InvoiceController::class, 'schedule'])->middleware('permission:installments.manage')->name('invoices.schedule');
        Route::get('invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
        Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
    });

    Route::middleware('permission:payments.view')->group(function () {
        Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/create', [PaymentController::class, 'create'])->middleware('permission:payments.create')->name('payments.create');
        Route::post('payments', [PaymentController::class, 'store'])->middleware('permission:payments.create')->name('payments.store');
        Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::post('payments/{payment}/void', [PaymentController::class, 'void'])->middleware('permission:payments.void')->name('payments.void');
        Route::get('payments/{payment}/print', [PaymentController::class, 'print'])->name('payments.print');
        Route::get('payments/{payment}/pdf', [PaymentController::class, 'pdf'])->name('payments.pdf');
    });

    Route::get('installments', [InstallmentController::class, 'index'])->middleware('permission:installments.view')->name('installments.index');

    Route::middleware('permission:notifications.view')->group(function () {
        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    });

    Route::get('reports', [ReportController::class, 'index'])->middleware('permission:reports.view')->name('reports.index');
    Route::get('reports/export', [ReportController::class, 'export'])->middleware('permission:reports.export')->name('reports.export');

    Route::middleware('permission:users.view')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])->middleware('permission:users.manage')->name('users.create');
        Route::post('users', [UserController::class, 'store'])->middleware('permission:users.manage')->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->middleware('permission:users.manage')->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->middleware('permission:users.manage')->name('users.update');
    });

    Route::middleware('permission:roles.view')->group(function () {
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('roles', [RoleController::class, 'store'])->middleware('permission:roles.manage')->name('roles.store');
        Route::put('roles/{role}', [RoleController::class, 'update'])->middleware('permission:roles.manage')->name('roles.update');
    });

    Route::middleware('permission:activity.view')->group(function () {
        Route::get('activity', [ActivityController::class, 'index'])->name('activity.index');
        Route::get('activity/logins', [ActivityController::class, 'logins'])->name('activity.logins');
    });

    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('settings/payment-methods', [SettingController::class, 'storeMethod'])->name('settings.methods.store');
        Route::put('settings/payment-methods/{method}', [SettingController::class, 'updateMethod'])->name('settings.methods.update');
    });

    Route::middleware('permission:backups.manage')->group(function () {
        Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('backups', [BackupController::class, 'store'])->name('backups.store');
        Route::get('backups/{filename}', [BackupController::class, 'download'])->name('backups.download');
        Route::post('backups/restore', [BackupController::class, 'restore'])->name('backups.restore');
        Route::delete('backups/{filename}', [BackupController::class, 'destroy'])->name('backups.destroy');
    });
});

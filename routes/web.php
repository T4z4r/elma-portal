<?php

use App\Http\Controllers\BillingController;
use App\Http\Controllers\BillingInvoiceController;
use App\Http\Controllers\CraftNmbBillingController;
use App\Http\Controllers\InvoiceManagementController;
use App\Http\Controllers\InvoiceBrandingController;
use App\Http\Controllers\SystemSettingsController;
use App\Http\Controllers\ChargeController;
use App\Http\Controllers\ChargeScheduleController;
use App\Http\Controllers\ClientPortfolioController;
use App\Http\Controllers\ClientUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PayoutController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\DatabaseBrowserController;
use App\Http\Controllers\PaymentTestController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ClientPortalAuthController;
use App\Http\Controllers\ClientPortalController;
use App\Http\Controllers\ClientChargeController;
use App\Http\Controllers\ClientPortalPasswordController;
use App\Http\Controllers\ClientPortalUserController;
use App\Http\Controllers\ClientSubmittedInvoiceController;
use App\Http\Controllers\ClientInvoiceReviewController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
});
Route::get('/client/login', [ClientPortalAuthController::class, 'create'])->name('client.login');
Route::post('/client/login', [ClientPortalAuthController::class, 'store'])->middleware('throttle:login')->name('client.login.store');
Route::get('/client/forgot-password', [ClientPortalAuthController::class, 'forgotPassword'])->name('client.password.request');
Route::post('/client/forgot-password', [ClientPortalAuthController::class, 'sendResetLink'])->middleware('throttle:login')->name('client.password.email');
Route::get('/client/reset-password/{token}', [ClientPortalAuthController::class, 'resetPasswordForm'])->name('client.password.reset');
Route::post('/client/reset-password', [ClientPortalAuthController::class, 'resetPassword'])->middleware('throttle:login')->name('client.password.update-reset');
Route::post('/client/logout', [ClientPortalAuthController::class, 'destroy'])->middleware('auth:client')->name('client.logout');
Route::middleware(['auth:client', 'client.portal'])->prefix('client')->name('client.')->group(function () {
    Route::get('/', [ClientPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/password/change', [ClientPortalPasswordController::class, 'edit'])->name('password.edit');
    Route::post('/password/change', [ClientPortalPasswordController::class, 'update'])->name('password.update');
    Route::get('/transactions', [ClientPortalController::class, 'transactions'])->name('transactions');
    Route::get('/transactions/download-pdf', [ClientPortalController::class, 'downloadTransactionsPdf'])->name('transactions.pdf');
    Route::get('/billing', [ClientPortalController::class, 'billing'])->name('billing');
    Route::get('/invoices', [ClientSubmittedInvoiceController::class, 'index'])->name('submitted-invoices.index');
    Route::post('/invoices', [ClientSubmittedInvoiceController::class, 'store'])->name('submitted-invoices.store');
    Route::put('/invoices/{invoice}', [ClientSubmittedInvoiceController::class, 'update'])->name('submitted-invoices.update');
    Route::delete('/invoices/{invoice}', [ClientSubmittedInvoiceController::class, 'destroy'])->name('submitted-invoices.destroy');
    Route::get('/invoices/{invoice}', [ClientSubmittedInvoiceController::class, 'show'])->name('submitted-invoices.show');
    Route::get('/invoices/{invoice}/attachment', [ClientSubmittedInvoiceController::class, 'attachmentForClient'])->name('submitted-invoices.attachment');
    Route::get('/charges', [ClientChargeController::class, 'calculator'])->name('charges.calculator');
    Route::get('/charges/reference-bands', [ClientChargeController::class, 'bands'])->name('charges.bands');
    Route::get('/users', [ClientPortalUserController::class, 'index'])->name('users.index');
    Route::post('/users', [ClientPortalUserController::class, 'store'])->name('users.store');
    Route::put('/users/{clientUser}', [ClientPortalUserController::class, 'update'])->name('users.update');
});
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::get('/', function (\Illuminate\Http\Request $request) {
    if ($request->user('client')) {
        return redirect()->route('client.dashboard');
    }

    return redirect()->route('dashboard');
});

Route::get('/shared-invoices/{token}', [BillingInvoiceController::class, 'shared'])->middleware('throttle:30,1')->name('billing.invoices.shared');

Route::middleware(['auth', 'portal.admin', 'portal.password-change'])->group(function () {
    Route::get('/password/change', [PasswordController::class, 'edit'])->name('password.change');
    Route::post('/password/change', [PasswordController::class, 'update'])->name('password.change.update');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::middleware('can:billing.view')->prefix('invoice-register')->name('invoice-register.')->group(function () {
        Route::get('/', [InvoiceManagementController::class, 'index'])->name('index');
        Route::get('/{type}/{invoice}/download', [InvoiceManagementController::class, 'download'])->whereIn('type', ['client', 'craft-nmb'])->whereNumber('invoice')->name('download');
        Route::get('/{type}/{invoice}/edit', [InvoiceManagementController::class, 'edit'])->whereIn('type', ['client', 'craft-nmb'])->whereNumber('invoice')->name('edit');
        Route::put('/{type}/{invoice}', [InvoiceManagementController::class, 'update'])->whereIn('type', ['client', 'craft-nmb'])->whereNumber('invoice')->name('update');
        Route::delete('/{type}/{invoice}', [InvoiceManagementController::class, 'destroy'])->whereIn('type', ['client', 'craft-nmb'])->whereNumber('invoice')->name('destroy');
    });
    Route::middleware('can:billing.view')->prefix('client-invoices')->name('client-invoice-review.')->group(function () {
        Route::get('/', [ClientInvoiceReviewController::class, 'index'])->name('index');
        Route::get('/{invoice}', [ClientInvoiceReviewController::class, 'show'])->name('show');
        Route::get('/{invoice}/attachment', [ClientSubmittedInvoiceController::class, 'attachmentForInternal'])->name('attachment');
        Route::patch('/{invoice}/status', [ClientInvoiceReviewController::class, 'updateStatus'])->name('status');
        Route::delete('/{invoice}', [ClientSubmittedInvoiceController::class, 'destroyInternal'])->name('destroy');
    });
    Route::middleware('can:billing.view')->prefix('craft-to-nmb')->name('craft-nmb.')->group(function () {
        Route::get('/', [CraftNmbBillingController::class, 'index'])->name('index');
        Route::get('/invoices/create', [CraftNmbBillingController::class, 'create'])->name('invoices.create');
        Route::post('/invoices', [CraftNmbBillingController::class, 'store'])->name('invoices.store');
        Route::get('/invoices/{invoice}', [CraftNmbBillingController::class, 'show'])->name('invoices.show');
    });
    Route::middleware('can:transactions.view')->group(function () {
        Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/export', [TransactionController::class, 'export'])->name('transactions.export');
    });
    Route::middleware('can:database.view')->group(function () {
        Route::get('/database', [DatabaseBrowserController::class, 'index'])->name('database.index');
        Route::get('/database/{table}', [DatabaseBrowserController::class, 'show'])->name('database.show');
    });
    Route::middleware('can:clients.view')->group(function () {
        Route::get('/clients', [ClientPortfolioController::class, 'index'])->name('clients.index');
        Route::get('/clients/{clientId}', [ClientPortfolioController::class, 'show'])->where('clientId', '[^/]+')->name('clients.show');
    });
    Route::middleware('can:clients.manage')->group(function () {
        Route::get('/clients/{clientId}/users', [ClientUserController::class, 'index'])->where('clientId', '[^/]+')->name('clients.users.index');
        Route::post('/clients/{clientId}/users', [ClientUserController::class, 'store'])->where('clientId', '[^/]+')->name('clients.users.store');
        Route::put('/clients/{clientId}/users/{clientUser}', [ClientUserController::class, 'update'])->where('clientId', '[^/]+')->name('clients.users.update');
        Route::post('/clients/{clientId}/users/{clientUser}/enable-login', [ClientUserController::class, 'enableLogin'])->where('clientId', '[^/]+')->name('clients.users.enable-login');
        Route::put('/clients/{clientId}/users/{clientUser}/reset-password', [ClientUserController::class, 'resetPassword'])->where('clientId', '[^/]+')->name('clients.users.password.reset');
        Route::delete('/clients/{clientId}/users/{clientUser}', [ClientUserController::class, 'destroy'])->where('clientId', '[^/]+')->name('clients.users.destroy');
    });
    Route::get('/client-portfolio', fn (\Illuminate\Http\Request $request) => redirect()->route('clients.index', $request->query()))->middleware('can:clients.view')->name('clients.portfolio');
    Route::get('/billing', [BillingController::class, 'index'])->middleware('can:billing.view')->name('billing.index');
    Route::get('/billing/runs/create', [BillingController::class, 'create'])->middleware('can:billing.view')->name('billing.runs.create');
    Route::post('/billing/runs', [BillingController::class, 'createRun'])->middleware('can:billing.view')->name('billing.runs.store');
    Route::post('/billing/invoices', [BillingInvoiceController::class, 'generate'])->middleware('can:billing.view')->name('billing.invoices.generate');
    Route::post('/billing/invoices/{invoice}/share', [BillingInvoiceController::class, 'share'])->middleware('can:billing.view')->name('billing.invoices.share');
    Route::get('/billing/invoices/{invoice}', [BillingInvoiceController::class, 'show'])->middleware('can:billing.view')->name('billing.invoices.show');
    Route::post('/billing/close', [BillingController::class, 'close'])->middleware('can:billing.close')->name('billing.close');
    Route::post('/billing/decision', [BillingController::class, 'decision'])->middleware('can:billing.decide')->name('billing.decision');
    Route::get('/payouts', [PayoutController::class, 'index'])->middleware('can:payouts.view')->name('payouts.index');
    Route::post('/payouts', [PayoutController::class, 'create'])->middleware('can:payouts.manage')->name('payouts.create');
    Route::post('/payouts/{batchId}/refresh', [PayoutController::class, 'refresh'])->middleware('can:payouts.manage')->name('payouts.refresh');
    Route::post('/payouts/{batchId}/reconcile', [PayoutController::class, 'reconcile'])->middleware('can:payouts.manage')->name('payouts.reconcile');
    Route::get('/charges', [ChargeController::class, 'index'])->middleware('can:charges.view')->name('charges.index');
    Route::get('/charges/reference-schedule', [ChargeScheduleController::class, 'index'])->middleware('can:charges.view')->name('charges.schedule');
    Route::get('/payment-test-console', [PaymentTestController::class, 'index'])->middleware('can:payment-tests.view')->name('payment-tests.index');
    Route::post('/payment-test-console/presets', [PaymentTestController::class, 'savePreset'])->middleware('can:payment-tests.presets.manage')->name('payment-tests.presets.store');
    Route::post('/payment-test-console', [PaymentTestController::class, 'send'])->middleware(['can:payment-tests.send', 'throttle:10,1'])->name('payment-tests.send');

    Route::middleware(['portal.super-admin', 'can:users.manage'])->group(function () {
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::put('/users/{user}/password', [UserManagementController::class, 'resetPassword'])->name('users.password.reset');
        Route::get('/settings/invoice-branding', [InvoiceBrandingController::class, 'edit'])->name('settings.invoice-branding.edit');
        Route::put('/settings/invoice-branding', [InvoiceBrandingController::class, 'update'])->name('settings.invoice-branding.update');
        Route::get('/settings/system', [SystemSettingsController::class, 'edit'])->name('settings.system.edit');
        Route::put('/settings/system', [SystemSettingsController::class, 'update'])->name('settings.system.update');
    });
});

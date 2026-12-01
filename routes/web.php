<?php

use App\Http\Controllers\BillingController;
use App\Http\Controllers\ChargeController;
use App\Http\Controllers\ChargeScheduleController;
use App\Http\Controllers\ClientPortfolioController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PayoutController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\DatabaseBrowserController;
use App\Http\Controllers\PaymentTestController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
});
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware(['auth', 'portal.admin', 'portal.password-change'])->group(function () {
    Route::get('/password/change', [PasswordController::class, 'edit'])->name('password.change');
    Route::post('/password/change', [PasswordController::class, 'update'])->name('password.change.update');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/export', [TransactionController::class, 'export'])->name('transactions.export');
    Route::get('/database', [DatabaseBrowserController::class, 'index'])->name('database.index');
    Route::get('/database/{table}', [DatabaseBrowserController::class, 'show'])->name('database.show');
    Route::get('/clients', [ClientPortfolioController::class, 'index'])->name('clients.index');
    Route::get('/clients/{clientId}', [ClientPortfolioController::class, 'show'])->where('clientId', '[^/]+')->name('clients.show');
    Route::get('/client-portfolio', fn (\Illuminate\Http\Request $request) => redirect()->route('clients.index', $request->query()))->name('clients.portfolio');
    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::post('/billing/close', [BillingController::class, 'close'])->name('billing.close');
    Route::post('/billing/decision', [BillingController::class, 'decision'])->name('billing.decision');
    Route::get('/payouts', [PayoutController::class, 'index'])->name('payouts.index');
    Route::post('/payouts', [PayoutController::class, 'create'])->name('payouts.create');
    Route::post('/payouts/{batchId}/refresh', [PayoutController::class, 'refresh'])->name('payouts.refresh');
    Route::post('/payouts/{batchId}/reconcile', [PayoutController::class, 'reconcile'])->name('payouts.reconcile');
    Route::get('/charges', [ChargeController::class, 'index'])->name('charges.index');
    Route::get('/charges/reference-schedule', [ChargeScheduleController::class, 'index'])->name('charges.schedule');
    Route::get('/payment-test-console', [PaymentTestController::class, 'index'])->name('payment-tests.index');
    Route::post('/payment-test-console/presets', [PaymentTestController::class, 'savePreset'])->name('payment-tests.presets.store');
    Route::post('/payment-test-console', [PaymentTestController::class, 'send'])->middleware('throttle:10,1')->name('payment-tests.send');

    Route::middleware('portal.super-admin')->group(function () {
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::put('/users/{user}/password', [UserManagementController::class, 'resetPassword'])->name('users.password.reset');
    });
});

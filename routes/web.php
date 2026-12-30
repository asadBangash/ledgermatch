<?php

use App\Http\Controllers\Auth\BusinessAuthController;
use App\Http\Controllers\Auth\RetailerAuthController;
use App\Http\Controllers\Auth\SuperAdminAuthController;
use App\Http\Controllers\Retailer\DashboardController as RetailerDashboardController;
use App\Http\Controllers\Business\AllocationController;
use App\Http\Controllers\Business\BankStatementController;
use App\Http\Controllers\Business\DashboardController;
use App\Http\Controllers\Business\InvoiceController;
use App\Http\Controllers\Business\PaymentController;
use App\Http\Controllers\Business\ReconciliationController;
use App\Http\Controllers\Business\RetailerController;
use App\Http\Controllers\Business\AskLedgerController;
use App\Http\Controllers\Business\BusinessSmtpController;
use App\Http\Controllers\Business\CreditLimitController;
use App\Http\Controllers\Business\ReminderController;
use App\Http\Controllers\Business\ReviewController;
use App\Http\Controllers\Business\SubscriptionController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\SuperAdmin\SmtpController as SuperAdminSmtpController;
use App\Http\Controllers\SuperAdmin\StripeController as SuperAdminStripeController;
use App\Http\Controllers\Public\RetailerConfirmationController;
use App\Http\Controllers\SuperAdmin\AuditController as SuperAdminAuditController;
use App\Http\Controllers\SuperAdmin\BusinessController as SuperAdminBusinessController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\Business\NotificationController as BusinessNotificationController;
use App\Http\Controllers\SuperAdmin\NotificationController as SuperAdminNotificationController;
use App\Http\Controllers\SuperAdmin\PlanController as SuperAdminPlanController;
use App\Http\Controllers\SuperAdmin\SubscriptionPaymentController as SuperAdminSubscriptionPaymentController;
use App\Http\Controllers\SuperAdmin\SettingsController as SuperAdminSettingsController;
use App\Http\Controllers\SuperAdmin\UserController as SuperAdminUserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [BusinessAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [BusinessAuthController::class, 'login']);
    Route::get('/register', [BusinessAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [BusinessAuthController::class, 'register']);

    Route::get('/superadmin/login', [SuperAdminAuthController::class, 'showLogin'])->name('superadmin.login');
    Route::post('/superadmin/login', [SuperAdminAuthController::class, 'login']);
    Route::post('/superadmin/login/demo', [SuperAdminAuthController::class, 'demoLogin'])->name('superadmin.login.demo');

    Route::get('/retailer/login', [RetailerAuthController::class, 'showLogin'])->name('retailer.login');
    Route::post('/retailer/login', [RetailerAuthController::class, 'login']);
    Route::post('/retailer/login/demo', [RetailerAuthController::class, 'demoLogin'])->name('retailer.login.demo');
});

Route::post('/logout', [BusinessAuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::post('/superadmin/logout', [SuperAdminAuthController::class, 'logout'])->middleware('superadmin.auth')->name('superadmin.logout');
Route::post('/retailer/logout', [RetailerAuthController::class, 'logout'])->middleware('retailer.auth')->name('retailer.logout');

Route::middleware('retailer.auth')->prefix('retailer')->name('retailer.')->group(function () {
    Route::get('/dashboard', [RetailerDashboardController::class, 'index'])->name('dashboard');
});

Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

Route::get('/confirm/{token}', [RetailerConfirmationController::class, 'show'])->name('confirmation.show');
Route::post('/confirm/{token}', [RetailerConfirmationController::class, 'submit'])->name('confirmation.submit');

Route::middleware(['auth', 'business'])->prefix('app')->name('business.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/retailers', [RetailerController::class, 'index'])->name('retailers.index');
    Route::post('/retailers', [RetailerController::class, 'store'])->name('retailers.store');
    Route::put('/retailers/{retailer}', [RetailerController::class, 'update'])->name('retailers.update');

    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoices.edit');
    Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');

    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::post('/payments/{payment}/assign', [PaymentController::class, 'assign'])->name('payments.assign');

    Route::get('/bank-statements', [BankStatementController::class, 'index'])->name('bank.index');
    Route::post('/bank-statements', [BankStatementController::class, 'store'])->name('bank.store');

    Route::get('/reconciliation', [ReconciliationController::class, 'index'])->name('reconciliation.index');
    Route::post('/reconciliation/run', [ReconciliationController::class, 'run'])->name('reconciliation.run');

    Route::get('/pending', [ReviewController::class, 'pending'])->name('pending.index');
    Route::get('/unallocated', [ReviewController::class, 'unallocated'])->name('unallocated.index');
    Route::get('/allocations', [AllocationController::class, 'index'])->name('allocations.index');
    Route::get('/allocations/export', [AllocationController::class, 'export'])->name('allocations.export');
    Route::post('/allocations/{allocation}/reverse', [AllocationController::class, 'reverse'])->name('allocations.reverse');
    Route::get('/aliases', [ReviewController::class, 'aliases'])->name('aliases.index');
    Route::get('/credit-limits', [CreditLimitController::class, 'index'])->name('credit.index');
    Route::patch('/credit-limits/{retailer}', [CreditLimitController::class, 'update'])->name('credit.update');
    Route::get('/risk', [ReviewController::class, 'risk'])->name('risk.index');
    Route::get('/aging', [ReviewController::class, 'aging'])->name('aging.index');
    Route::get('/reminders', [ReminderController::class, 'index'])->name('reminders.index');
    Route::post('/reminders/settings', [ReminderController::class, 'updateSettings'])->name('reminders.settings');
    Route::post('/reminders/send', [ReminderController::class, 'send'])->name('reminders.send');
    Route::get('/ask', [AskLedgerController::class, 'index'])->name('ask.index');
    Route::post('/ask/query', [AskLedgerController::class, 'query'])->name('ask.query');
    Route::get('/settings/smtp', [BusinessSmtpController::class, 'show'])->name('smtp.index');
    Route::post('/settings/smtp', [BusinessSmtpController::class, 'update'])->name('smtp.update');
    Route::post('/settings/smtp/test-connection', [BusinessSmtpController::class, 'testConnection'])->name('smtp.test-connection');
    Route::post('/settings/smtp/test-email', [BusinessSmtpController::class, 'sendTestEmail'])->name('smtp.test-email');
    Route::get('/reports', [ReviewController::class, 'reports'])->name('reports.index');
    Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
    Route::post('/subscription/payment', [SubscriptionController::class, 'submitPayment'])->name('subscription.payment');
    Route::get('/subscription/payments/{payment}/proof', [SubscriptionController::class, 'proof'])->name('subscription.proof');
    Route::get('/notifications', [BusinessNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [BusinessNotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('/notifications/{notification}', [BusinessNotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/subscription/checkout', [SubscriptionController::class, 'checkout'])->name('subscription.checkout');
    Route::get('/subscription/success', [SubscriptionController::class, 'success'])->name('subscription.success');
    Route::post('/subscription/portal', [SubscriptionController::class, 'portal'])->name('subscription.portal');
    Route::get('/settings', [ReviewController::class, 'settings'])->name('settings.index');
    Route::post('/settings', [ReviewController::class, 'updateSettings'])->name('settings.update');
    Route::get('/profile', [ReviewController::class, 'profile'])->name('profile.index');
    Route::post('/profile', [ReviewController::class, 'updateProfile'])->name('profile.update');
    Route::get('/confirmation-preview', [ReviewController::class, 'confirmationPreview'])->name('confirmation.preview');
});

Route::middleware('superadmin.auth')->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::redirect('/', '/superadmin/dashboard');
    Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/businesses', [SuperAdminBusinessController::class, 'index'])->name('businesses.index');
    Route::post('/businesses', [SuperAdminBusinessController::class, 'store'])->name('businesses.store');
    Route::get('/businesses/{business}', [SuperAdminBusinessController::class, 'show'])->name('businesses.show');
    Route::post('/businesses/{business}/toggle-status', [SuperAdminBusinessController::class, 'toggleStatus'])->name('businesses.toggle');
    Route::get('/users', [SuperAdminUserController::class, 'index'])->name('users.index');
    Route::post('/users/{user}/toggle-status', [SuperAdminUserController::class, 'toggleStatus'])->name('users.toggle');
    Route::post('/users/{user}/cycle-role', [SuperAdminUserController::class, 'cycleRole'])->name('users.cycle-role');
    Route::get('/plans', [SuperAdminPlanController::class, 'index'])->name('plans.index');
    Route::post('/plans', [SuperAdminPlanController::class, 'store'])->name('plans.store');
    Route::put('/plans/{plan}', [SuperAdminPlanController::class, 'update'])->name('plans.update');
    Route::get('/payments', [SuperAdminSubscriptionPaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments/{payment}/approve', [SuperAdminSubscriptionPaymentController::class, 'approve'])->name('payments.approve');
    Route::post('/payments/{payment}/reject', [SuperAdminSubscriptionPaymentController::class, 'reject'])->name('payments.reject');
    Route::get('/notifications', [SuperAdminNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [SuperAdminNotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('/notifications/{notification}', [SuperAdminNotificationController::class, 'markRead'])->name('notifications.read');
    Route::get('/settings', [SuperAdminSettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SuperAdminSettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/smtp', [SuperAdminSmtpController::class, 'update'])->name('settings.smtp.update');
    Route::post('/settings/smtp/test-connection', [SuperAdminSmtpController::class, 'testConnection'])->name('settings.smtp.test-connection');
    Route::post('/settings/smtp/test-email', [SuperAdminSmtpController::class, 'sendTestEmail'])->name('settings.smtp.test-email');
    Route::post('/settings/stripe', [SuperAdminStripeController::class, 'update'])->name('settings.stripe.update');
    Route::post('/settings/stripe/test-connection', [SuperAdminStripeController::class, 'testConnection'])->name('settings.stripe.test-connection');
    Route::get('/audit-logs', [SuperAdminAuditController::class, 'index'])->name('audit.index');
});
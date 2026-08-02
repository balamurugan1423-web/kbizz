<?php
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\GoldLoanController;
use App\Http\Controllers\Api\ChitGroupController;
use App\Http\Controllers\Api\RestaurantController;
use App\Http\Controllers\Api\SubscriptionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------
| Public — no token needed
|--------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);
});

/*
|--------------------------------------------------
| Protected — Sanctum token required
|--------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::prefix('auth')->group(function () {
        Route::post('/logout',  [AuthController::class, 'logout']);
        Route::get('/me',       [AuthController::class, 'me']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
    });

    // ── Tenant Scoped Routes (requires active subscription/trial)
    Route::middleware('tenant')->group(function () {
        
        // Dashboard
        Route::prefix('dashboard')->group(function () {
            Route::get('/summary',       [DashboardController::class, 'summary']);
            Route::get('/revenue-chart', [DashboardController::class, 'revenueChart']);
            Route::get('/alerts',        [DashboardController::class, 'alerts']);
            Route::get('/recent-invoices',[DashboardController::class, 'recentInvoices']);
            Route::get('/low-stock',     [DashboardController::class, 'lowStock']);
            Route::get('/gold-loans-due',[DashboardController::class, 'goldLoansDue']);
        });

        // Customers (full CRUD)
        Route::put('customers/{id}/toggle-active', [CustomerController::class, 'toggleActive']);
        Route::apiResource('customers', CustomerController::class);

        // Staff & Permissions
        Route::get('/staff/permissions',      [\App\Http\Controllers\Api\StaffController::class, 'getPermissions']);
        Route::put('/staff/{id}/permissions', [\App\Http\Controllers\Api\StaffController::class, 'updatePermissions']);
        Route::apiResource('staff',            \App\Http\Controllers\Api\StaffController::class);

        // Products & Stock adjustments
        Route::put('products/{id}/toggle-active', [ProductController::class, 'toggleActive']);
        Route::apiResource('products', ProductController::class);
        Route::post('products/{id}/adjust-stock', [ProductController::class, 'adjustStock']);
        // Invoices
        Route::apiResource('invoices', InvoiceController::class);
        // Payments
        Route::apiResource('payments', PaymentController::class);
        // Expenses
        Route::apiResource('expenses', ExpenseController::class);
        // Reports
        Route::prefix('reports')->group(function () {
            Route::get('/profit-loss', [ReportController::class, 'profitLoss']);
            Route::get('/sales',       [ReportController::class, 'sales']);
            Route::get('/expenses',    [ReportController::class, 'expenses']);
            Route::get('/inventory',   [ReportController::class, 'inventory']);
        });

        // Gold Loans
        Route::apiResource('gold-loans', GoldLoanController::class);
        Route::post('gold-loans/{id}/payment', [GoldLoanController::class, 'addPayment']);
        Route::post('gold-loans/{id}/auction', [GoldLoanController::class, 'auction']);

        // Chit Funds
        Route::apiResource('chit-groups', ChitGroupController::class);
        Route::post('chit-groups/{id}/members', [ChitGroupController::class, 'addMember']);
        Route::delete('chit-groups/{id}/members/{memberId}', [ChitGroupController::class, 'removeMember']);
        Route::post('chit-groups/{id}/auctions', [ChitGroupController::class, 'recordAuction']);
        Route::post('chit-groups/{id}/collections/{collectionId}/pay', [ChitGroupController::class, 'payCollection']);

        // Restaurant & Dining
        Route::prefix('restaurant')->group(function () {
            Route::get('/tables',         [RestaurantController::class, 'listTables']);
            Route::post('/tables',        [RestaurantController::class, 'storeTable']);
            Route::delete('/tables/{id}', [RestaurantController::class, 'destroyTable']);

            Route::get('/orders',         [RestaurantController::class, 'listOrders']);
            Route::post('/orders',        [RestaurantController::class, 'placeOrder']);
            Route::get('/orders/{id}',    [RestaurantController::class, 'showOrder']);
            Route::post('/orders/{id}/status', [RestaurantController::class, 'updateStatus']);
            Route::post('/orders/{id}/bill',   [RestaurantController::class, 'billOrder']);
        });

        // SMS Integration (MSG91)
        Route::prefix('settings/sms')->group(function () {
            Route::get('/', [\App\Http\Controllers\Api\SmsSettingsController::class, 'getSettings']);
            Route::post('/', [\App\Http\Controllers\Api\SmsSettingsController::class, 'updateSettings']);
            Route::get('/logs', [\App\Http\Controllers\Api\SmsSettingsController::class, 'getLogs']);
            Route::post('/test', [\App\Http\Controllers\Api\SmsSettingsController::class, 'sendTestSms']);
        });

        // Audit Logs
        Route::get('/audit-logs', [\App\Http\Controllers\Api\AuditLogController::class, 'index']);

        // Daily Finance Lending Module
        Route::prefix('daily-finance')->group(function () {
            Route::get('/dashboard', [\App\Http\Controllers\Api\DailyFinanceController::class, 'dashboard']);
            Route::get('/reports', [\App\Http\Controllers\Api\DailyFinanceController::class, 'reports']);
            Route::get('/loans', [\App\Http\Controllers\Api\DailyFinanceController::class, 'index']);
            Route::post('/loans', [\App\Http\Controllers\Api\DailyFinanceController::class, 'store']);
            Route::put('/loans/{id}', [\App\Http\Controllers\Api\DailyFinanceController::class, 'update']);
            Route::delete('/loans/{id}', [\App\Http\Controllers\Api\DailyFinanceController::class, 'destroy']);
            Route::post('/loans/{id}/collect', [\App\Http\Controllers\Api\DailyFinanceController::class, 'collect']);
            Route::get('/loans/{id}/disbursement-pdf', [\App\Http\Controllers\Api\DailyFinanceController::class, 'downloadDisbursementReceipt']);
            Route::get('/loans/{id}/invoice-pdf', [\App\Http\Controllers\Api\DailyFinanceController::class, 'downloadGstInvoice']);
        });

        // Invoice Templates & Module PDF Exports (v1 API namespace)
        Route::prefix('v1')->group(function () {
            Route::get('/invoice-templates', [\App\Http\Controllers\Api\InvoiceTemplateController::class, 'index']);
            Route::post('/invoice-templates', [\App\Http\Controllers\Api\InvoiceTemplateController::class, 'store']);
            Route::put('/invoice-templates/{id}', [\App\Http\Controllers\Api\InvoiceTemplateController::class, 'update']);
            Route::delete('/invoice-templates/{id}', [\App\Http\Controllers\Api\InvoiceTemplateController::class, 'destroy']);
            Route::post('/invoice-templates/{id}/duplicate', [\App\Http\Controllers\Api\InvoiceTemplateController::class, 'duplicate']);
            Route::post('/invoice-templates/{id}/set-default', [\App\Http\Controllers\Api\InvoiceTemplateController::class, 'setDefault']);
            Route::get('/invoice-templates/{id}/preview', [\App\Http\Controllers\Api\InvoiceTemplateController::class, 'preview']);
            Route::post('/invoice-templates/{id}/preview', [\App\Http\Controllers\Api\InvoiceTemplateController::class, 'previewWithData']);

            // Module specific PDF downloads utilizing templates
            Route::get('/invoices/{id}/pdf', [\App\Http\Controllers\Api\InvoiceController::class, 'downloadPdf']);
            Route::get('/receipts/{id}/pdf', [\App\Http\Controllers\Api\PaymentController::class, 'downloadPdf']);
            Route::get('/gold-loans/{id}/pdf', [\App\Http\Controllers\Api\GoldLoanController::class, 'downloadPdf']);
            Route::get('/chit-groups/{id}/pdf', [\App\Http\Controllers\Api\ChitGroupController::class, 'downloadCollectionPdf']);

            // User column preferences
            Route::get('/user-columns', [\App\Http\Controllers\Api\UserColumnPreferenceController::class, 'show']);
            Route::put('/user-columns', [\App\Http\Controllers\Api\UserColumnPreferenceController::class, 'update']);
        });

        // Admin Impersonation Routes
        Route::prefix('v1/admin')->group(function () {
            Route::middleware(['super_admin', 'throttle:impersonation'])->post('/companies/{id}/impersonate', [\App\Http\Controllers\Api\AdminImpersonationController::class, 'loginAsCompany']);
            Route::middleware('super_admin')->get('/impersonation/logs', [\App\Http\Controllers\Api\AdminImpersonationController::class, 'impersonationLogs']);
            
            Route::post('/impersonation/exit', [\App\Http\Controllers\Api\AdminImpersonationController::class, 'exitImpersonation']);
            Route::get('/impersonation/status', [\App\Http\Controllers\Api\AdminImpersonationController::class, 'status']);
        });
    });

    // Subscriptions (accessible even if subscription status is expired)
    Route::prefix('subscription')->group(function () {
        Route::get('/status',       [SubscriptionController::class, 'currentSubscription']);
        Route::post('/create-order', [SubscriptionController::class, 'createOrder']);
        Route::post('/verify',       [SubscriptionController::class, 'verifyPayment']);
    });

    // Super Admin Operations
    Route::middleware('super_admin')->prefix('admin')->group(function () {
        Route::get('/companies',          [\App\Http\Controllers\Api\SuperAdminController::class, 'companies']);
        Route::get('/companies/{id}',     [\App\Http\Controllers\Api\SuperAdminController::class, 'companyDetails']);
        Route::put('/companies/{id}',     [\App\Http\Controllers\Api\SuperAdminController::class, 'updateCompany']);
        Route::put('/companies/{id}/permissions', [\App\Http\Controllers\Api\SuperAdminController::class, 'updateCompanyPermissions']);
        Route::delete('/companies/{id}',  [\App\Http\Controllers\Api\SuperAdminController::class, 'deleteCompany']);
        Route::get('/revenue/stats',      [\App\Http\Controllers\Api\SuperAdminController::class, 'revenueStats']);
    });

    // ── Future modules (uncomment as we build)
    // Route::apiResource('payments',  PaymentController::class);
    // Route::apiResource('expenses',  ExpenseController::class);
    // Route::apiResource('gold-loans',GoldLoanController::class);
    // Route::apiResource('chit-groups',ChitGroupController::class);

});
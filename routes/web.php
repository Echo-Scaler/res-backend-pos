<?php

use App\Http\Controllers\Web\AccountSecurityController;
use App\Http\Controllers\Web\AdminAuthController;
use App\Http\Controllers\Web\AdminDashboardController;
use App\Http\Controllers\Web\AuditLogController;
use App\Http\Controllers\Web\BusinessSettingsController;
use App\Http\Controllers\Web\CashDrawerController;
use App\Http\Controllers\Web\CashierCheckoutController;
use App\Http\Controllers\Web\CustomerController;
use App\Http\Controllers\Web\CustomerOrderController;
use App\Http\Controllers\Web\DiningTableController;
use App\Http\Controllers\Web\EmployeeController;
use App\Http\Controllers\Web\ExpenseController;
use App\Http\Controllers\Web\InventoryController;
use App\Http\Controllers\Web\KdsController;
use App\Http\Controllers\Web\LocaleController;
use App\Http\Controllers\Web\MenuController;
use App\Http\Controllers\Web\OrderVerificationController;
use App\Http\Controllers\Web\PaymentManagementController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\RestaurantSettingsController;
use App\Http\Controllers\Web\RoleDashboardController;
use App\Http\Controllers\Web\RolePermissionController;
use App\Http\Controllers\Web\SelfCheckoutKioskController;
use App\Http\Controllers\Web\StaffFloorController;
use App\Http\Controllers\Web\TaxServiceSettingController;
use Illuminate\Support\Facades\Route;

// Root route redirects to role dashboard if authenticated, or login
Route::get('/', [AdminAuthController::class, 'showLoginForm'])->name('home');

// Authentication Routes
Route::get('/lang/{locale}', [LocaleController::class, 'switch'])->name('lang.switch');
Route::get('/admin/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('admin.login.submit');
Route::get('/admin/two-factor-challenge', [AdminAuthController::class, 'showTwoFactorChallenge'])->name('admin.two-factor.challenge');
Route::post('/admin/two-factor-challenge', [AdminAuthController::class, 'verifyTwoFactorChallenge'])
    ->middleware('throttle:5,1')
    ->name('admin.two-factor.verify');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

// 1. OWNER Executive Portal & Back-Office
Route::middleware(['auth', 'role:OWNER'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', function () {
        return redirect()->route('admin.dashboard');
    });
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // 14 Owner Modules
    Route::get('/settings/restaurant', [RestaurantSettingsController::class, 'edit'])->name('settings.restaurant');
    Route::post('/settings/restaurant', [RestaurantSettingsController::class, 'update'])->name('settings.restaurant.update');
    Route::get('/settings/restaurant/data', [RestaurantSettingsController::class, 'apiShow'])->name('settings.restaurant.data');
    Route::get('/roles-permissions', [RolePermissionController::class, 'index'])->name('roles.permissions');
    Route::post('/roles-permissions/update-role', [RolePermissionController::class, 'updateRole'])->name('roles.permissions.updateRole');
    Route::post('/roles-permissions/toggle-permission', [RolePermissionController::class, 'togglePermission'])->name('roles.permissions.togglePermission');
    Route::get('/payments', [PaymentManagementController::class, 'index'])->name('payments.index');
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/customers/lookup', [CustomerController::class, 'lookupByPhone'])->name('customers.lookup');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::post('/customers/{customer}/points', [CustomerController::class, 'adjustPoints'])->name('customers.points');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/data', [ReportController::class, 'apiData'])->name('reports.data');
    Route::get('/reports/export', [ReportController::class, 'exportCsv'])->name('reports.export');
    Route::get('/settings/tax', [TaxServiceSettingController::class, 'edit'])->name('settings.tax');
    Route::post('/settings/tax', [TaxServiceSettingController::class, 'update'])->name('settings.tax.update');
    Route::get('/settings/tax/data', [TaxServiceSettingController::class, 'apiData'])->name('settings.tax.data');
    Route::post('/settings/tax/simulate', [TaxServiceSettingController::class, 'simulate'])->name('settings.tax.simulate');
    Route::get('/settings/business', [BusinessSettingsController::class, 'edit'])->name('settings.business');
    Route::post('/settings/business', [BusinessSettingsController::class, 'update'])->name('settings.business.update');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.logs');
    Route::get('/audit-logs/export', [AuditLogController::class, 'exportCsv'])->name('audit.logs.export');
    Route::get('/audit-logs/data', [AuditLogController::class, 'apiData'])->name('audit.logs.data');
    Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show'])->name('audit.logs.show');
    // Account Security & Governance Module
    Route::get('/account/security', [AccountSecurityController::class, 'show'])->name('account.security');
    Route::put('/account/security/password', [AccountSecurityController::class, 'updatePassword'])->name('account.security.password');
    Route::put('/account/security/pin', [AccountSecurityController::class, 'updatePin'])->name('account.security.pin');
    Route::post('/account/security/two-factor/enable', [AccountSecurityController::class, 'enableTwoFactor'])->name('account.security.2fa.enable');
    Route::post('/account/security/two-factor/confirm', [AccountSecurityController::class, 'confirmTwoFactor'])->name('account.security.2fa.confirm');
    Route::delete('/account/security/two-factor', [AccountSecurityController::class, 'disableTwoFactor'])->name('account.security.2fa.disable');
    Route::delete('/account/security/sessions/{session_id}', [AccountSecurityController::class, 'revokeSession'])->name('account.security.sessions.revoke');
    Route::post('/account/security/sessions/logout-others', [AccountSecurityController::class, 'logoutOtherDevices'])->name('account.security.sessions.logout-others');
    Route::get('/account/security/backup/download', [AccountSecurityController::class, 'downloadBackup'])->name('account.security.backup.download');
});

// Operations Management: Accessible by OWNER & MANAGER
Route::middleware(['auth', 'role:OWNER|MANAGER'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('employees', EmployeeController::class);

    // Expense Management Module
    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::get('/expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::get('/expenses/reports', [ExpenseController::class, 'reports'])->name('expenses.reports');
    Route::get('/expenses/export', [ExpenseController::class, 'exportCsv'])->name('expenses.export');
    Route::get('/expenses/categories', [ExpenseController::class, 'categories'])->name('expenses.categories');
    Route::post('/expenses/categories', [ExpenseController::class, 'storeCategory'])->name('expenses.categories.store');
    Route::put('/expenses/categories/{category}', [ExpenseController::class, 'updateCategory'])->name('expenses.categories.update');
    Route::get('/expenses/vendors', [ExpenseController::class, 'vendors'])->name('expenses.vendors');
    Route::post('/expenses/vendors', [ExpenseController::class, 'storeVendor'])->name('expenses.vendors.store');
    Route::put('/expenses/vendors/{vendor}', [ExpenseController::class, 'updateVendor'])->name('expenses.vendors.update');
    Route::get('/expenses/budgets', [ExpenseController::class, 'budgets'])->name('expenses.budgets');
    Route::post('/expenses/budgets', [ExpenseController::class, 'storeBudget'])->name('expenses.budgets.store');
    Route::get('/expenses/recurring', [ExpenseController::class, 'recurring'])->name('expenses.recurring');
    Route::post('/expenses/recurring', [ExpenseController::class, 'storeRecurring'])->name('expenses.recurring.store');
    Route::post('/expenses/recurring/trigger', [ExpenseController::class, 'triggerRecurring'])->name('expenses.recurring.trigger');
    Route::get('/expenses/{expense}', [ExpenseController::class, 'show'])->name('expenses.show');
    Route::get('/expenses/{expense}/edit', [ExpenseController::class, 'edit'])->name('expenses.edit');
    Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
    Route::post('/expenses/{expense}/submit', [ExpenseController::class, 'submit'])->name('expenses.submit');
    Route::post('/expenses/{expense}/approve', [ExpenseController::class, 'approve'])->name('expenses.approve');
    Route::post('/expenses/{expense}/reject', [ExpenseController::class, 'reject'])->name('expenses.reject');
    Route::post('/expenses/{expense}/pay', [ExpenseController::class, 'pay'])->name('expenses.pay');
    Route::post('/expenses/{expense}/void', [ExpenseController::class, 'void'])->name('expenses.void');

    // Menu & Products
    Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
    Route::post('/menu/categories', [MenuController::class, 'storeCategory'])->name('menu.categories.store');
    Route::post('/menu/products', [MenuController::class, 'storeProduct'])->name('menu.products.store');
    Route::put('/menu/products/{product}', [MenuController::class, 'updateProduct'])->name('menu.products.update');
    Route::post('/menu/products/{product}/toggle', [MenuController::class, 'toggleProductAvailability'])->name('menu.products.toggle');
    Route::delete('/menu/products/{product}', [MenuController::class, 'destroyProduct'])->name('menu.products.destroy');

    // Inventory Stocks, Thresholds & Reports
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/report', [InventoryController::class, 'report'])->name('inventory.report');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::put('/inventory/{inventoryItem}', [InventoryController::class, 'update'])->name('inventory.update');
    Route::post('/inventory/{inventoryItem}/restock', [InventoryController::class, 'restock'])->name('inventory.restock');
    Route::delete('/inventory/{inventoryItem}', [InventoryController::class, 'destroy'])->name('inventory.destroy');

    // Dining Tables & Dynamic QR Code Management (Saizeriya Floor Operations)
    Route::get('/tables', [DiningTableController::class, 'index'])->name('tables.index');
    Route::post('/tables', [DiningTableController::class, 'store'])->name('tables.store');
    Route::get('/tables/batch-print', [DiningTableController::class, 'batchPrintStands'])->name('tables.batch-print');
    Route::get('/tables/{table}', [DiningTableController::class, 'show'])->name('tables.show');
    Route::put('/tables/{table}', [DiningTableController::class, 'update'])->name('tables.update');
    Route::patch('/tables/{table}/status', [DiningTableController::class, 'updateStatus'])->name('tables.updateStatus');
    Route::post('/tables/{table}/regenerate-qr', [DiningTableController::class, 'regenerateQr'])->name('tables.regenerateQr');
    Route::get('/tables/{table}/print-stand', [DiningTableController::class, 'printStand'])->name('tables.print-stand');
    Route::post('/tables/{table}/transfer', [DiningTableController::class, 'transfer'])->name('tables.transfer');
    Route::delete('/tables/{table}', [DiningTableController::class, 'destroy'])->name('tables.destroy');
});

// Operations Management: Order Verification & Expediter Pass (Accessible by OWNER, MANAGER, CASHIER, STAFF)
Route::middleware(['auth', 'role:OWNER|MANAGER|CASHIER|STAFF'])->prefix('admin/orders')->name('admin.orders.')->group(function () {
    Route::get('/', [OrderVerificationController::class, 'index'])->name('index');
    Route::get('/verification', [OrderVerificationController::class, 'index'])->name('verification');
    Route::post('/{order}/verify', [OrderVerificationController::class, 'verify'])->name('verify');
    Route::post('/{order}/reprint', [OrderVerificationController::class, 'reprint'])->name('reprint');
    Route::get('/{order}/print-kitchen-chit', [OrderVerificationController::class, 'printKitchenChit'])->name('printKitchenChit');
    Route::get('/{order}/print-customer-bill', [OrderVerificationController::class, 'printCustomerBill'])->name('printCustomerBill');
    Route::get('/{order}/print-both-slips', [OrderVerificationController::class, 'printBothSlips'])->name('printBothSlips');
    Route::post('/simulate', [CustomerOrderController::class, 'simulate'])->name('simulate');
});

// Customer Mobile QR Scan Routes (Public Web Menu & Self-Ordering)
Route::get('/order/table/{qr_token}', [CustomerOrderController::class, 'show'])->name('customer.order.table');
Route::post('/order/table/{qr_token}', [CustomerOrderController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('customer.order.submit');

// Self-Checkout Kiosk Routes (Takeaway Pre-Pay & Dine-In Bill Scan Post-Pay)
Route::prefix('kiosk')->name('kiosk.')->group(function () {
    Route::get('/', [SelfCheckoutKioskController::class, 'index'])->name('index');
    Route::get('/lookup/{orderNumber}', [SelfCheckoutKioskController::class, 'lookupOrder'])
        ->middleware('throttle:30,1')
        ->name('lookup');
    Route::post('/takeaway', [SelfCheckoutKioskController::class, 'storeTakeaway'])
        ->middleware('throttle:15,1')
        ->name('takeaway.store');
    Route::post('/orders/{order}/settle', [SelfCheckoutKioskController::class, 'settleOrder'])
        ->middleware('throttle:15,1')
        ->name('orders.settle');
    Route::post('/orders/{order}/void-item', [SelfCheckoutKioskController::class, 'voidOrderItem'])
        ->middleware('throttle:10,1')
        ->name('orders.voidItem');
});

// Kitchen Display System (KDS) Auto-Dispatch Screen
Route::middleware(['auth', 'role:OWNER|MANAGER|CASHIER|STAFF'])->prefix('kds')->name('kds.')->group(function () {
    Route::get('/', [KdsController::class, 'index'])->name('index');
    Route::get('/tickets', [KdsController::class, 'tickets'])->name('tickets');
    Route::post('/tickets/{ticket}/bump', [KdsController::class, 'bump'])->name('tickets.bump');
});

// 2. MANAGER Operations & Floor Management Portal
Route::middleware(['auth', 'role:OWNER|MANAGER'])->prefix('manager')->name('manager.')->group(function () {
    Route::get('/', function () {
        return redirect()->route('manager.dashboard');
    });
    Route::get('/dashboard', [RoleDashboardController::class, 'managerIndex'])->name('dashboard');
});

// 3. CASHIER POS Register & Checkout Counter Portal
Route::middleware(['auth', 'role:OWNER|MANAGER|CASHIER'])->prefix('cashier')->name('cashier.')->group(function () {
    Route::get('/', function () {
        return redirect()->route('cashier.dashboard');
    });
    Route::get('/dashboard', [CashierCheckoutController::class, 'index'])->name('dashboard');
    Route::get('/live-state', [CashierCheckoutController::class, 'liveState'])->name('liveState');
    Route::get('/orders/{order}/details', [CashierCheckoutController::class, 'getOrderDetails'])->name('orders.details');
    Route::post('/orders/{order}/split', [CashierCheckoutController::class, 'splitBill'])->name('orders.split');
    Route::post('/orders/{order}/settle', [CashierCheckoutController::class, 'settleOrder'])->name('orders.settle');
    Route::get('/orders/{order}/receipt', [CashierCheckoutController::class, 'printReceipt'])->name('orders.receipt');

    // Cash Drawer Shift Sessions
    Route::post('/shift/open', [CashDrawerController::class, 'openShift'])->name('shift.open');
    Route::post('/shift/cash-in-out', [CashDrawerController::class, 'cashInOut'])->name('shift.cashInOut');
    Route::post('/shift/close', [CashDrawerController::class, 'closeShift'])->name('shift.close');
    Route::get('/shift/{session}/z-report', [CashDrawerController::class, 'printZReport'])->name('shift.zReport');
});

// 4. STAFF / Waiter Floor Ordering Portal
Route::middleware(['auth', 'role:OWNER|MANAGER|STAFF'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', function () {
        return redirect()->route('staff.dashboard');
    });
    Route::get('/dashboard', [StaffFloorController::class, 'index'])->name('dashboard');
    Route::post('/orders', [StaffFloorController::class, 'storeOrder'])->name('orders.store');
    Route::post('/orders/{order}/add-items', [StaffFloorController::class, 'addItems'])->name('orders.addItems');
    Route::post('/tables/request-bill', [StaffFloorController::class, 'requestBill'])->name('tables.requestBill');
});

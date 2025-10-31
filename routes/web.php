<?php

use Illuminate\Support\Facades\Route;

// ========== Controllers Imports ==========
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Public\ReservationController as PublicReservation;
use App\Http\Controllers\Public\LandingController as PublicLanding;
use App\Http\Controllers\Admin\DashboardController as AdminDash;
use App\Http\Controllers\Admin\UserController as AdminUsers;
use App\Http\Controllers\Admin\TableController as AdminTables;
use App\Http\Controllers\Admin\MenuController as AdminMenus;
use App\Http\Controllers\Admin\CustomerController as AdminCustomers;
use App\Http\Controllers\Admin\PromoController as AdminPromos;
use App\Http\Controllers\Admin\PriceRuleController as AdminPriceRules;
use App\Http\Controllers\Admin\SettingsController as AdminSettings;
use App\Http\Controllers\Admin\AuditLogController as AdminAuditLogs;
use App\Http\Controllers\Admin\TransactionController as AdminTransactions;
use App\Http\Controllers\Admin\QrTableTokenController as AdminQrTokens;
use App\Http\Controllers\Admin\ReservationController as AdminReservations;
use App\Http\Controllers\Admin\FinanceController as AdminFinance;
use App\Http\Controllers\Waiter\DashboardController as WaiterDashboard;
use App\Http\Controllers\Waiter\FloorController as WaiterFloor;
use App\Http\Controllers\Waiter\OrderController as WaiterOrders;
use App\Http\Controllers\Waiter\ReportController as WaiterReports;
use App\Http\Controllers\Pos\DashboardController as PosDash;
use App\Http\Controllers\Pos\OrderController as PosOrders;
use App\Http\Controllers\Pos\PromoController as PosPromos;
use App\Http\Controllers\Pos\PaymentController as PosPayments;
use App\Http\Controllers\Pos\ReceiptController as PosReceipt;
use App\Http\Controllers\Pos\TransactionController as PosTransactions;
use App\Http\Controllers\Owner\DashboardController as OwnerDash;
use App\Http\Controllers\Owner\ReportController as OwnerReports;
use App\Http\Controllers\Owner\StoreController as OwnerStore;
use App\Http\Controllers\Kds\KdsController;
use App\Http\Controllers\Pos\ReportsController as PosReports;

// ========== PUBLIC ROUTES (No Auth) ==========
Route::view('/', 'landing');

Route::post('/reservations', [PublicReservation::class, 'store'])->name('public.reservations.store');
Route::get('/public/store-status', [PublicLanding::class, 'storeStatus'])->name('public.store.status');
Route::get('/public/promos', [PublicLanding::class, 'promos'])->name('public.promos');
Route::get('/public/menu-popular', [PublicLanding::class, 'popularMenus'])->name('public.menu.popular');

// ========== AUTH ROUTES ==========
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ========== PROTECTED ROUTES ==========
Route::middleware('auth')->group(function () {

    // ========== ADMIN ROUTES ==========
    Route::middleware('role:administrator')->prefix('admin')->name('admin.')->group(function () {

        // Dashboard
        Route::get('/dashboard', [AdminDash::class, 'index'])->name('dashboard');
        Route::get('/dashboard/sales-line', [AdminDash::class, 'salesLine'])->name('dashboard.salesLine');
        Route::get('/dashboard/payment-pie', [AdminDash::class, 'paymentPie'])->name('dashboard.paymentPie');
        Route::get('/dashboard/top-menu-bar', [AdminDash::class, 'topMenuBar'])->name('dashboard.topMenuBar');
        Route::get('/dashboard/category-stacked', [AdminDash::class, 'categoryStacked'])->name('dashboard.categoryStacked');
        Route::get('/dashboard/hourly-heatmap', [AdminDash::class, 'hourlyHeatmap'])->name('dashboard.hourlyHeatmap');
        Route::get('/dashboard/waiter-performance', [AdminDash::class, 'waiterPerformance'])->name('dashboard.waiterPerformance');
        Route::get('/dashboard/kds-sla', [AdminDash::class, 'kdsSla'])->name('dashboard.kdsSla');
        Route::get('/dashboard/last-transactions', [AdminDash::class, 'lastTransactions'])->name('dashboard.lastTransactions');
        Route::get('/dashboard/new-customers', [AdminDash::class, 'newCustomers'])->name('dashboard.newCustomers');

        // Search
        Route::get('/search', [AdminDash::class, 'search'])->name('search');

        // New Customers (7 days)
        Route::get('/new-customers',  [AdminDash::class, 'newCustomers'])->name('newCustomers');

        // Master Data Resources
        Route::resource('users', AdminUsers::class);
        Route::resource('tables', AdminTables::class);
        Route::resource('menus', AdminMenus::class);
        Route::resource('customers', AdminCustomers::class);
        Route::resource('price-rules', AdminPriceRules::class);

        // Table Actions
        Route::patch('/tables/{table}/toggle-status', [AdminTables::class, 'toggleStatus'])->name('tables.toggleStatus');

        // Promos
        Route::resource('promos', AdminPromos::class);
        Route::patch('/promos/{promo}/toggle-active', [AdminPromos::class, 'toggleActive'])->name('promos.toggleActive');
        Route::patch('/promos/{promo}/toggle-landing', [AdminPromos::class, 'toggleLanding'])->name('promos.toggleLanding');

        // Store Settings
        Route::get('/settings/store', [AdminSettings::class, 'store'])->name('settings.store');
        Route::post('/settings/store/open', [AdminSettings::class, 'open'])->name('settings.store.open');
        Route::post('/settings/store/close', [AdminSettings::class, 'close'])->name('settings.store.close');

        // Audit Logs
        Route::get('/audit-logs', [AdminAuditLogs::class, 'index'])->name('audit-logs.index');

        // Transactions
        Route::get('/transactions/print', [AdminTransactions::class, 'printList'])->name('transactions.print');
        Route::get('/transactions/{id}/print', [AdminTransactions::class, 'printShow'])->name('transactions.printOne');
        Route::resource('transactions', AdminTransactions::class)->only(['index', 'show']);

        // QR Tokens
        Route::get('/qr-tokens/{id}/svg', [AdminQrTokens::class, 'svg'])->name('qr-tokens.svg');
        Route::post('/qr-tokens/{id}/regenerate', [AdminQrTokens::class, 'regenerate'])->name('qr-tokens.regenerate');
        Route::resource('qr-tokens', AdminQrTokens::class)->only(['index', 'create', 'store', 'destroy']);

        // Reservations
        Route::resource('reservations', AdminReservations::class)->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);

        // Finance
        Route::get('/finance', [AdminFinance::class, 'index'])->name('finance.index');
        Route::get('/finance/print', [AdminFinance::class, 'print'])->name('finance.print');

        // ========== KDS ROUTES (ADMIN ONLY) ==========
        Route::prefix('kds')->name('kds.')->middleware(['auth', 'role:administrator'])->group(function () {
            Route::get('/', [KdsController::class, 'index'])->name('index');
            Route::get('/kds-sla', [AdminDash::class, 'kdsSla'])->name('kdsSla');
            Route::get('/feed', [KdsController::class, 'feedAll'])->name('feed');

            Route::get('/station/{station}', [KdsController::class, 'show'])->name('tickets');
            Route::get('/station/{station}/feed', [KdsController::class, 'feedStation'])->name('tickets.feed');

            // NEW — hapus satu item & clear massal
            Route::delete('/events/{item}', [KdsController::class, 'destroyItem'])->name('events.destroy');
            Route::delete('/station/{station}/clear-done', [KdsController::class, 'clearDone'])->name('tickets.clearDone');

            // patch status
            Route::patch('/events/{event}/start', [KdsController::class, 'updateStatus'])->name('start');
            Route::patch('/events/{event}/done', [KdsController::class, 'updateStatus'])->name('done');
            Route::patch('/events/{event}/recall', [KdsController::class, 'updateStatus'])->name('recall');
            Route::patch('/events/{event}/status', [KdsController::class, 'updateStatus'])->name('events.update');

            Route::delete('/items/{item}', [KdsController::class, 'destroyItem'])->name('items.destroy');
            Route::delete('/done/clear', [KdsController::class, 'clearDone'])->name('done.clear');
        });
    });

    // ========== WAITER (Menu Management) ==========
    Route::middleware(['role:administrator,waiter', 'audit'])->prefix('waiter')->name('waiter.')->group(function () {
        Route::resource('menus', \App\Http\Controllers\Waiter\MenuController::class);
        Route::post('/menus/{menu}/photo', [\App\Http\Controllers\Waiter\MenuController::class, 'uploadPhoto'])->name('menus.photo.upload');
        Route::delete('/menus/{menu}/photo', [\App\Http\Controllers\Waiter\MenuController::class, 'destroyPhoto'])->name('menus.photo.delete');
    });

    // ========== WAITER ROUTES ==========
    Route::middleware('role:waiter')->prefix('waiter')->name('waiter.')->group(function () {

        // Dashboard
        Route::get('/dashboard', [WaiterDashboard::class, 'index'])->name('dashboard');
        Route::get('/dashboard/sales-hourly', [WaiterDashboard::class, 'salesHourly'])->name('dashboard.salesHourly');
        Route::get('/dashboard/top-menus', [WaiterDashboard::class, 'topMenus'])->name('dashboard.topMenus');
        Route::get('/dashboard/kds-sla', [WaiterDashboard::class, 'kdsSla'])->name('dashboard.kdsSla');
        Route::get('/dashboard/order-status', [WaiterDashboard::class, 'orderStatus'])->name('dashboard.orderStatus');
        Route::get('/dashboard/payment-mix', [WaiterDashboard::class, 'paymentMix'])->name('dashboard.paymentMix');
        Route::get('/dashboard/recent-orders', [WaiterDashboard::class, 'recentOrders'])->name('dashboard.recentOrders');

        // Floor Management
        Route::get('/floor', [WaiterFloor::class, 'index'])->name('floor');

        // Orders
        Route::get('/orders', [WaiterOrders::class, 'index'])->name('orders.index');
        Route::post('/orders', [WaiterOrders::class, 'store'])->name('orders.store');
        Route::get('/orders/{order}', [WaiterOrders::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/edit', [WaiterOrders::class, 'edit'])->name('orders.edit');
        Route::get('/orders/{order}/summary', [WaiterOrders::class, 'summary'])->name('orders.summary');
        Route::patch('/orders/{order}/move-table', [WaiterOrders::class, 'moveTable'])->name('orders.moveTable');
        Route::patch('/orders/{order}/done', [WaiterOrders::class, 'markDone'])->name('orders.done');

        // Order Items
        Route::post('/orders/{order}/items', [WaiterOrders::class, 'addItem'])->name('orders.items.add');
        Route::patch('/orders/{order}/items/{item}', [WaiterOrders::class, 'updateItem'])->name('orders.items.update');
        Route::delete('/orders/{order}/items/{item}', [WaiterOrders::class, 'removeItem'])->name('orders.items.remove');

        // Promos
        Route::post('/orders/{order}/apply-promo', [WaiterOrders::class, 'applyPromo'])->name('orders.applyPromo');
        Route::delete('/orders/{order}/promos/{usage}', [WaiterOrders::class, 'removePromo'])->name('orders.removePromo');

        // Kitchen Operations
        Route::post('/orders/{order}/send', [WaiterOrders::class, 'sendToKitchen'])->name('orders.send');

        // Pelanggan
        Route::get('/customers/search', [\App\Http\Controllers\Waiter\OrderController::class, 'searchCustomers'])
            ->name('customers.search');

        Route::patch('/orders/{order}/assign-customer', [\App\Http\Controllers\Waiter\OrderController::class, 'assignCustomer'])
            ->name('orders.assignCustomer');

        // Reports
        Route::get('/reports', [WaiterReports::class, 'index'])->name('reports.index');
        Route::get('/reports/sales-line', [WaiterReports::class, 'salesLine'])->name('reports.salesLine');
        Route::get('/reports/hourly', [WaiterReports::class, 'hourly'])->name('reports.hourly');
        Route::get('/reports/payment-methods', [WaiterReports::class, 'paymentMethods'])->name('reports.paymentMethods');
        Route::get('/reports/top-menus', [WaiterReports::class, 'topMenus'])->name('reports.topMenus');
        Route::get('/reports/discounts', [WaiterReports::class, 'discounts'])->name('reports.discounts');
        Route::get('/reports/tables', [WaiterReports::class, 'tables'])->name('reports.tables');
        Route::get('/reports/print', [WaiterReports::class, 'print'])->name('reports.print');
        Route::get('/reports/export.csv', [WaiterReports::class, 'exportCsv'])->name('reports.exportCsv');

        // Search
        Route::get('/search', [WaiterDashboard::class, 'search'])->name('search');
    });

    // ========== POS / KASIR ROUTES ==========
    Route::middleware('role:kasir')->prefix('pos')->name('pos.')->group(function () {
        // Dashboard
        Route::get('/dashboard',                    [PosDash::class, 'index'])->name('dashboard');
        Route::get('/dashboard/today-hourly',       [PosDash::class, 'todayHourly'])->name('dashboard.todayHourly');
        Route::get('/dashboard/methods-pie',        [PosDash::class, 'methodsPie'])->name('dashboard.methodsPie');
        Route::get('/dashboard/top-menus-today',    [PosDash::class, 'topMenusToday'])->name('dashboard.topMenusToday');
        Route::get('/dashboard/category-bar-today', [PosDash::class, 'categoryBarToday'])->name('dashboard.categoryBarToday');
        Route::get('/dashboard/last-transactions',  [PosDash::class, 'lastTransactions'])->name('dashboard.lastTransactions');
        Route::get('/dashboard/cash-drawer-summary', [PosDash::class, 'cashDrawerSummary'])->name('dashboard.cashDrawerSummary');
        Route::get('/dashboard/category-revenue-split', [PosDash::class, 'categoryRevenueSplit'])->name('dashboard.categoryRevenueSplit');

        // Orders
        Route::get('/orders',                 [PosOrders::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}',         [PosOrders::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/summary', [PosOrders::class, 'summary'])->name('orders.summary');
        Route::patch('/orders/{order}/status', [PosOrders::class, 'setStatus'])->name('orders.setStatus');

        // Order Items (opsi koreksi sebelum bayar)
        Route::post('/orders/{order}/items',          [\App\Http\Controllers\Pos\OrderItemController::class, 'add'])->name('orders.items.add');
        Route::patch('/orders/{order}/items/{item}',   [\App\Http\Controllers\Pos\OrderItemController::class, 'update'])->name('orders.items.update');
        Route::delete('/orders/{order}/items/{item}',   [\App\Http\Controllers\Pos\OrderItemController::class, 'remove'])->name('orders.items.remove');

        // Promo
        Route::post('/orders/{order}/apply-promo',    [PosPromos::class, 'store'])->name('promo.apply');
        Route::delete('/orders/{order}/promos/{usage}', [PosPromos::class, 'destroy'])->name('orders.removePromo');

        // Payment / Close Bill
        Route::post('/orders/{order}/close-bill', [PosPayments::class, 'closeBill'])->name('orders.closeBill');

        // Transactions & Receipts
        Route::get('/transactions',                           [PosTransactions::class, 'index'])->name('transactions.index');
        Route::get('/transactions/export.pdf',                [PosTransactions::class, 'exportPdf'])->name('transactions.export.pdf');
        Route::get('/transactions/{transaction}/receipt',     [PosReceipt::class, 'showHtml'])->name('transactions.receipt.html');
        Route::get('/transactions/{transaction}/receipt.pdf', [PosReceipt::class, 'showPdf'])->name('transactions.receipt.pdf');
        Route::post('/transactions/{transaction}/status',     [PosTransactions::class, 'setStatus'])->name('transactions.setStatus');

        // Reports
        Route::get('/reports',                   [PosReports::class, 'index'])->name('reports.index');
        Route::get('/reports/print',             [PosReports::class, 'print'])->name('reports.print');

        // Endpoints data (chart/summary) – dipakai halaman index
        Route::get('/reports/revenue-daily.json',    [PosReports::class, 'revenueDaily'])->name('reports.revenueDaily');
        Route::get('/reports/payment-mix.json',      [PosReports::class, 'paymentMix'])->name('reports.paymentMix');
        Route::get('/reports/top-menus.json',        [PosReports::class, 'topMenus'])->name('reports.topMenus');
        Route::get('/reports/category-revenue.json', [PosReports::class, 'categoryRevenue'])->name('reports.categoryRevenue');

        // Global search (dipakai layout kasir)
        Route::get('/search', [PosDash::class, 'search'])->name('search');
    });

    // ========== OWNER ROUTES ==========
    Route::middleware('role:owner')->prefix('owner')->name('owner.')->group(function () {

        // Dashboard + feeds
        Route::get('/dashboard',                  [OwnerDash::class, 'index'])->name('dashboard');
        Route::get('/dashboard/sales-line',       [OwnerDash::class, 'salesLine'])->name('dashboard.salesLine');
        Route::get('/dashboard/payment-pie',      [OwnerDash::class, 'paymentPie'])->name('dashboard.paymentPie');
        Route::get('/dashboard/top-menu-bar',     [OwnerDash::class, 'topMenuBar'])->name('dashboard.topMenuBar');
        Route::get('/dashboard/category-stacked', [OwnerDash::class, 'categoryStacked'])->name('dashboard.categoryStacked');
        Route::get('/dashboard/hourly-heatmap',   [OwnerDash::class, 'hourlyHeatmap'])->name('dashboard.hourlyHeatmap');

        // Reports (read-only)
        Route::get('/reports/sales',                 [OwnerReports::class, 'sales'])->name('reports.sales');
        Route::get('/reports/print',                 [OwnerReports::class, 'print'])->name('reports.print');
        // JSON feeds utk halaman reports
        Route::get('/reports/revenue-daily.json',    [OwnerReports::class, 'revenueDaily'])->name('reports.revenueDaily');
        Route::get('/reports/payment-mix.json',      [OwnerReports::class, 'paymentMix'])->name('reports.paymentMix');
        Route::get('/reports/top-menus.json',        [OwnerReports::class, 'topMenus'])->name('reports.topMenus');
        Route::get('/reports/category-revenue.json', [OwnerReports::class, 'categoryRevenue'])->name('reports.categoryRevenue');

        // Store open/close
        Route::post('/store/open',  [OwnerStore::class, 'open'])->name('store.open');
        Route::post('/store/close', [OwnerStore::class, 'close'])->name('store.close');
    });

    // ========== KDS ROUTES (shared untuk waiter, kasir, admin) ==========
    Route::middleware(['auth', 'role:administrator,waiter,kasir'])->group(function () {
        // WAITER
        Route::prefix('waiter/kds')->name('waiter.kds.')->group(function () {
            Route::get('/', [KdsController::class, 'index'])->name('index');
            Route::get('/station/{station}', [KdsController::class, 'show'])->name('tickets');
            Route::get('/station/{station}/feed', [KdsController::class, 'feedStation'])->name('tickets.feed');
            Route::patch('/events/{event}/status', [KdsController::class, 'updateStatus'])->name('events.update');

            // NEW — hapus satu item & clear massal
            Route::delete('/events/{item}', [KdsController::class, 'destroyItem'])->name('events.destroy');
            Route::delete('/station/{station}/clear-done', [KdsController::class, 'clearDone'])->name('tickets.clearDone');

            Route::delete('/items/{item}', [KdsController::class, 'destroyItem'])->name('items.destroy');
            Route::delete('/done/clear', [KdsController::class, 'clearDone'])->name('done.clear');
        });

        // POS / KASIR
        Route::prefix('pos/kds')->name('pos.kds.')->group(function () {
            Route::get('/', [KdsController::class, 'index'])->name('index');
            Route::get('/station/{station}', [KdsController::class, 'show'])->name('tickets');
            Route::get('/station/{station}/feed', [KdsController::class, 'feedStation'])->name('tickets.feed');
            Route::patch('/events/{event}/status', [KdsController::class, 'updateStatus'])->name('events.update');

            // NEW — hapus satu item & clear massal
            Route::delete('/events/{item}', [KdsController::class, 'destroyItem'])->name('events.destroy');
            Route::delete('/station/{station}/clear-done', [KdsController::class, 'clearDone'])->name('tickets.clearDone');

            Route::delete('/items/{item}', [KdsController::class, 'destroyItem'])->name('items.destroy');
            Route::delete('/done/clear', [KdsController::class, 'clearDone'])->name('done.clear');
        });
    });
});

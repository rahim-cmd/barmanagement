<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\RegisterBarController;
use App\Http\Controllers\Auth\BarAdminForgotPasswordController;
use App\Http\Controllers\Auth\BarAdminResetPasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\AdminPanelController;
use App\Http\Controllers\SuperAdminBarModuleController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\LiveUpdateController;

Route::get('/', function () {
    return view('welcome');
});

// legacy route used by auth redirects
Route::get('/home', function () {
    return redirect()->route('dashboard');
});

// Public routes
Route::get('/register/bar', [RegisterBarController::class, 'create'])->name('register.bar');
Route::post('/register/bar', [RegisterBarController::class, 'store'])->name('register.bar.submit');

// Bar admin password reset
Route::middleware('guest')->group(function () {
    Route::get('/bar-admin/password/forgot', [BarAdminForgotPasswordController::class, 'create'])
        ->name('bar-admin.password.request');
    Route::post('/bar-admin/password/forgot', [BarAdminForgotPasswordController::class, 'store'])
        ->name('bar-admin.password.email');
    Route::get('/bar-admin/password/reset/{token}', [BarAdminResetPasswordController::class, 'create'])
        ->name('bar-admin.password.reset');
    Route::post('/bar-admin/password/reset', [BarAdminResetPasswordController::class, 'store'])
        ->name('bar-admin.password.update');
});

// Protected routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/live/snapshot', [LiveUpdateController::class, 'snapshot'])->name('live.snapshot');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Subscription routes (no CheckSubscription middleware for these)
    Route::middleware('ensure.bar.access')->group(function () {
        Route::get('/bars/{bar}/subscription', [SubscriptionController::class, 'show'])->name('subscription.show');
        Route::get('/bars/{bar}/subscription/renew', [SubscriptionController::class, 'renew'])->name('subscription.renew');
        Route::post('/bars/{bar}/subscription/renew', [SubscriptionController::class, 'processRenewal'])->name('subscription.process');
        Route::get('/bars/{bar}/subscription/locked', [SubscriptionController::class, 'locked'])->name('subscription.locked');
        Route::get('/bars/{bar}/subscription/expired', [SubscriptionController::class, 'expired'])->name('subscription.expired');
    });

    // Bar routes with subscription check
    Route::middleware(['ensure.bar.access', 'check.subscription', 'ensure.bar.admin.or.waiter'])->group(function () {
        // Orders
        Route::resource('orders', OrderController::class)->except('edit', 'update');
        Route::post('/orders/{order}/add-items', [OrderController::class, 'addItems'])->name('orders.add-items');
        Route::post('/orders/{order}/mark-preparing', [OrderController::class, 'markAsPrepairing'])->name('orders.mark-preparing');
        Route::post('/orders/{order}/mark-prepared', [OrderController::class, 'markAsPrepared'])->name('orders.mark-prepared');
        Route::post('/orders/{order}/mark-served', [OrderController::class, 'markAsServed'])->name('orders.mark-served');
        Route::post('/orders/{order}/generate-bill', [OrderController::class, 'generateBill'])->name('orders.generate-bill');

        // Bills
        Route::resource('bills', BillController::class)->only('index', 'show');
        Route::get('/bills/{bill}/edit', [BillController::class, 'edit'])->name('bills.edit');
        Route::patch('/bills/{bill}', [BillController::class, 'update'])->name('bills.update');
        Route::post('/bills/{bill}/mark-paid', [BillController::class, 'markAsPaid'])->name('bills.mark-paid');
        Route::get('/bills/{bill}/pdf', [BillController::class, 'pdf'])->name('bills.pdf');
        Route::get('/bills/{bill}/print', [BillController::class, 'print'])->name('bills.print');

        // Menu and Categories (Admin only)
        Route::middleware('ensure.bar.admin')->group(function () {
            Route::post('/tables', [OrderController::class, 'storeTable'])->name('tables.store');

            Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
            Route::post('/categories', [MenuController::class, 'storeCategory'])->name('categories.store');
            Route::patch('/categories/{category}', [MenuController::class, 'updateCategory'])->name('categories.update');
            Route::delete('/categories/{category}', [MenuController::class, 'destroyCategory'])->name('categories.destroy');
            Route::post('/menu-items', [MenuController::class, 'storeItem'])->name('menu-items.store');
            Route::patch('/menu-items/{item}', [MenuController::class, 'updateItem'])->name('menu-items.update');
            Route::delete('/menu-items/{item}', [MenuController::class, 'destroyItem'])->name('menu-items.destroy');

            Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
            Route::get('/staff/performance', [StaffController::class, 'performance'])->name('staff.performance');
            Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
            Route::patch('/staff/{user}/toggle-status', [StaffController::class, 'toggleStatus'])->name('staff.toggle-status');

            Route::get('/support/tickets', [SupportTicketController::class, 'barIndex'])->name('support.tickets.index');
            Route::post('/support/tickets', [SupportTicketController::class, 'barStore'])->name('support.tickets.store');
            Route::get('/support/tickets/{ticket}', [SupportTicketController::class, 'barShow'])->name('support.tickets.show');
            Route::patch('/support/tickets/{ticket}/close', [SupportTicketController::class, 'barClose'])->name('support.tickets.close');

            Route::get('/inventory/liquor', [InventoryController::class, 'index'])->name('inventory.index');
            Route::post('/inventory/liquor/items', [InventoryController::class, 'storeLiquorItem'])->name('inventory.store-item');
            Route::post('/inventory/liquor/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust');
            Route::get('/reports/liquor-sales', [InventoryController::class, 'reports'])->name('inventory.reports');
        });
    });

    // Super Admin Panel (no tenant isolation)
    Route::middleware('ensure.super.admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/bars', [AdminPanelController::class, 'index'])->name('bars.index');
        Route::get('/bars/create', [AdminPanelController::class, 'create'])->name('bars.create');
        Route::post('/bars', [AdminPanelController::class, 'store'])->name('bars.store');
        Route::get('/bars/{bar}', [AdminPanelController::class, 'show'])->name('bars.show');
        Route::get('/bars/{bar}/edit', [AdminPanelController::class, 'edit'])->name('bars.edit');
        Route::put('/bars/{bar}', [AdminPanelController::class, 'update'])->name('bars.update');
        Route::delete('/bars/{bar}', [AdminPanelController::class, 'destroy'])->name('bars.destroy');
        Route::post('/bars/{bar}/activate', [AdminPanelController::class, 'activate'])->name('bars.activate');
        Route::post('/bars/{bar}/suspend', [AdminPanelController::class, 'suspend'])->name('bars.suspend');
        Route::post('/bars/{bar}/unlock', [AdminPanelController::class, 'unlock'])->name('bars.unlock');
        Route::post('/bars/{bar}/extend-trial', [AdminPanelController::class, 'extendTrial'])->name('bars.extend-trial');
        Route::post('/bars/{bar}/extend-subscription', [AdminPanelController::class, 'extendSubscription'])->name('bars.extend-subscription');
        Route::post('/bars/{bar}/renew-with-gateway', [AdminPanelController::class, 'renewWithGateway'])->name('bars.renew-with-gateway');

        Route::post('/bars/{bar}/staff', [SuperAdminBarModuleController::class, 'storeStaff'])->name('bars.staff.store');
        Route::put('/bars/{bar}/staff/{user}', [SuperAdminBarModuleController::class, 'updateStaff'])->name('bars.staff.update');
        Route::delete('/bars/{bar}/staff/{user}', [SuperAdminBarModuleController::class, 'destroyStaff'])->name('bars.staff.destroy');

        Route::post('/bars/{bar}/categories', [SuperAdminBarModuleController::class, 'storeCategory'])->name('bars.categories.store');
        Route::put('/bars/{bar}/categories/{category}', [SuperAdminBarModuleController::class, 'updateCategory'])->name('bars.categories.update');
        Route::delete('/bars/{bar}/categories/{category}', [SuperAdminBarModuleController::class, 'destroyCategory'])->name('bars.categories.destroy');

        Route::post('/bars/{bar}/menu-items', [SuperAdminBarModuleController::class, 'storeMenuItem'])->name('bars.menu-items.store');
        Route::put('/bars/{bar}/menu-items/{menuItem}', [SuperAdminBarModuleController::class, 'updateMenuItem'])->name('bars.menu-items.update');
        Route::delete('/bars/{bar}/menu-items/{menuItem}', [SuperAdminBarModuleController::class, 'destroyMenuItem'])->name('bars.menu-items.destroy');

        Route::post('/bars/{bar}/orders', [SuperAdminBarModuleController::class, 'storeOrder'])->name('bars.orders.store');
        Route::put('/bars/{bar}/orders/{order}', [SuperAdminBarModuleController::class, 'updateOrder'])->name('bars.orders.update');
        Route::delete('/bars/{bar}/orders/{order}', [SuperAdminBarModuleController::class, 'destroyOrder'])->name('bars.orders.destroy');

        Route::get('/reports', [AdminPanelController::class, 'reports'])->name('reports.index');
        Route::get('/reports/export', [AdminPanelController::class, 'exportReport'])->name('reports.export');
        Route::get('/tickets', [SupportTicketController::class, 'superIndex'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [SupportTicketController::class, 'superShow'])->name('tickets.show');
        Route::patch('/tickets/{ticket}', [SupportTicketController::class, 'superUpdate'])->name('tickets.update');
    });
});

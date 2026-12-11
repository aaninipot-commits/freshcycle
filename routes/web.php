<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\Vendor;
use Illuminate\Support\Facades\Route;

// ---------- Public ----------
Route::view('/', 'landing')->name('landing');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');

Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendReset'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'reset'])->name('password.store');

Route::redirect('/admin', '/admin/dashboard');
Route::get('/admin/login', [AuthController::class, 'showAdminLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'adminLogin'])->middleware('throttle:10,1')->name('admin.login.submit');

// ---------- Any signed-in user ----------
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password/change', [PasswordController::class, 'showForce'])->name('password.force');
    Route::post('/password/change', [PasswordController::class, 'force'])->name('password.force.update');
});

Route::middleware('role:vendor,admin')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::get('/notifications/poll', [NotificationController::class, 'poll'])->name('notifications.poll');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readall');
    Route::get('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
});

// ---------- Vendor ----------
Route::middleware(['role:vendor', 'spoilage'])->name('vendor.')->group(function () {
    Route::get('/dashboard', [Vendor\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/inventory', [Vendor\InventoryController::class, 'index'])->name('inventory');
    Route::post('/inventory', [Vendor\InventoryController::class, 'store'])->name('inventory.store');
    Route::get('/inventory-history', [Vendor\InventoryController::class, 'history'])->name('inventory.history');
    Route::get('/inventory/{batch}', [Vendor\InventoryController::class, 'show'])->name('inventory.show');
    Route::put('/inventory/{batch}', [Vendor\InventoryController::class, 'update'])->name('inventory.update');
    Route::delete('/inventory/{batch}', [Vendor\InventoryController::class, 'destroy'])->name('inventory.destroy');
    Route::post('/inventory/{batch}/condition', [Vendor\InventoryController::class, 'updateCondition'])->name('inventory.condition');
    Route::get('/fruit-types', [Vendor\FruitTypeController::class, 'index'])->name('fruit-types.index');
    Route::post('/fruit-types', [Vendor\FruitTypeController::class, 'store'])->name('fruit-types.store');

    Route::get('/spoilage-alerts', [Vendor\AlertsController::class, 'spoilage'])->name('alerts');
    Route::get('/priority-sales', [Vendor\AlertsController::class, 'priority'])->name('priority');

    Route::get('/sales', [Vendor\SalesController::class, 'index'])->name('sales');
    Route::post('/sales', [Vendor\SalesController::class, 'store'])->name('sales.store');
    Route::delete('/sales/{sale}', [Vendor\SalesController::class, 'destroy'])->name('sales.destroy');

    Route::get('/waste-records', [Vendor\WasteController::class, 'index'])->name('waste');
    Route::post('/waste-records', [Vendor\WasteController::class, 'store'])->name('waste.store');
    Route::delete('/waste-records/{record}', [Vendor\WasteController::class, 'destroy'])->name('waste.destroy');

    Route::get('/purchasing-support', [Vendor\PurchasingController::class, 'index'])->name('purchasing');
    Route::get('/reports', [Vendor\ReportController::class, 'index'])->name('reports');

    Route::get('/profile', [Vendor\ProfileController::class, 'show'])->name('profile');
    Route::put('/profile', [Vendor\ProfileController::class, 'update'])->name('profile.update');

    Route::get('/settings', [Vendor\SettingsController::class, 'show'])->name('settings');
    Route::put('/settings', [Vendor\SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/password', [PasswordController::class, 'update'])->name('password.update');
    Route::delete('/settings/account', [Vendor\SettingsController::class, 'destroy'])->name('account.destroy');

    Route::get('/support', [Vendor\SupportController::class, 'index'])->name('support');
    Route::post('/support', [Vendor\SupportController::class, 'store'])->name('support.store');
    Route::post('/support/{supportRequest}/reply', [Vendor\SupportController::class, 'reply'])->name('support.reply');
});

// ---------- Admin ----------
Route::middleware(['role:admin', 'spoilage'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/vendors', [Admin\VendorController::class, 'index'])->name('vendors.index');
    Route::post('/vendors', [Admin\VendorController::class, 'store'])->name('vendors.store');
    Route::get('/vendors/{vendor}', [Admin\VendorController::class, 'show'])->name('vendors.show');
    Route::post('/vendors/{vendor}/approve', [Admin\VendorController::class, 'approve'])->name('vendors.approve');
    Route::post('/vendors/{vendor}/reject', [Admin\VendorController::class, 'reject'])->name('vendors.reject');
    Route::post('/vendors/{vendor}/suspend', [Admin\VendorController::class, 'suspend'])->name('vendors.suspend');
    Route::post('/vendors/{vendor}/reactivate', [Admin\VendorController::class, 'reactivate'])->name('vendors.reactivate');
    Route::post('/vendors/{vendor}/reset-password', [Admin\VendorController::class, 'resetPassword'])->name('vendors.reset');
    Route::delete('/vendors/{vendor}', [Admin\VendorController::class, 'destroy'])->name('vendors.destroy');

    Route::get('/support', [Admin\SupportController::class, 'index'])->name('support');
    Route::post('/support/{supportRequest}/reply', [Admin\SupportController::class, 'reply'])->name('support.reply');
    Route::post('/support/{supportRequest}/resolve', [Admin\SupportController::class, 'resolve'])->name('support.resolve');
    Route::post('/support/{supportRequest}/reopen', [Admin\SupportController::class, 'reopen'])->name('support.reopen');

    Route::get('/support-visitors', [Admin\VisitorMessageController::class, 'index'])->name('support.visitors');
    Route::post('/support-visitors/{contactMessage}/handled', [Admin\VisitorMessageController::class, 'handled'])->name('support.visitors.handled');
    Route::delete('/support-visitors/{contactMessage}', [Admin\VisitorMessageController::class, 'destroy'])->name('support.visitors.destroy');

    Route::get('/fruit-catalog', [Admin\FruitCatalogController::class, 'index'])->name('catalog');
    Route::post('/fruit-catalog', [Admin\FruitCatalogController::class, 'store'])->name('catalog.store');
    Route::put('/fruit-catalog/{fruitType}', [Admin\FruitCatalogController::class, 'update'])->name('catalog.update');
    Route::delete('/fruit-catalog/{fruitType}', [Admin\FruitCatalogController::class, 'destroy'])->name('catalog.destroy');

    Route::get('/system-reports', [Admin\ReportController::class, 'index'])->name('reports');
    Route::get('/activity-logs', [Admin\ActivityLogController::class, 'index'])->name('logs');

    Route::get('/profile', [Admin\AccountController::class, 'profile'])->name('profile');
    Route::put('/profile', [Admin\AccountController::class, 'updateProfile'])->name('profile.update');
    Route::get('/settings', [Admin\AccountController::class, 'settings'])->name('settings');
    Route::put('/settings', [Admin\AccountController::class, 'updateSettings'])->name('settings.update');
    Route::post('/settings/password', [PasswordController::class, 'update'])->name('password.update');
});
<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PosController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReceivableController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\StockOperationController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\MainController;
use App\Http\Controllers\User\CheckoutController;
use App\Http\Controllers\User\WishListController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MainController::class, 'home'])->name('home');
Route::get('/product-list', [MainController::class, 'productList'])->name('product-list');

Route::middleware(['guest'])->group(function () {
    Route::get('login', [AuthController::class, 'loginPage'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.authenticate');

    Route::get('register', [AuthController::class, 'registerPage'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->name('register.authenticate');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::middleware('staff')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
        Route::get('/admin/location', [DashboardController::class, 'location'])->name('admin.location');

        Route::get('/admin/stock-operations', [StockOperationController::class, 'index'])->name('admin.stock.operations');
        Route::post('/admin/stock-transfers', [StockOperationController::class, 'storeTransfer'])->name('admin.stock.transfer');
        Route::post('/admin/stock-adjustments', [StockOperationController::class, 'storeAdjustment'])->name('admin.stock.adjustment');

        Route::get('/admin/pos', [PosController::class, 'index'])->name('admin.pos.index');
        Route::post('/admin/pos', [PosController::class, 'store'])->name('admin.pos.store');

        Route::get('/admin/receivables', [ReceivableController::class, 'index'])->name('admin.receivables.index');
        Route::post('/admin/receivables', [ReceivableController::class, 'store'])->name('admin.receivables.store');
        Route::patch('/admin/receivables/{receivable}/pay', [ReceivableController::class, 'pay'])->name('admin.receivables.pay');
    });

    Route::middleware('admin')->group(function () {
        Route::get('/admin/wishlist', [DashboardController::class, 'wishlistAdmin'])->name('admin.wishlist');
        Route::post('/locations', [DashboardController::class, 'storeLocation'])->name('admin.locations.store');
        Route::get('/admin/reports/monthly', [DashboardController::class, 'monthlyReport'])->name('admin.reports.monthly');

        Route::get('/admin/staff', [StaffController::class, 'index'])->name('admin.staff.index');
        Route::post('/admin/staff', [StaffController::class, 'store'])->name('admin.staff.store');
        Route::patch('/admin/staff/{staff}/reset-password', [StaffController::class, 'resetPassword'])->name('admin.staff.reset-password');
        Route::delete('/admin/staff/{staff}', [StaffController::class, 'destroy'])->name('admin.staff.destroy');

        Route::resource('/admin/categories', CategoryController::class)->names([
            'index' => 'admin.categories.index',
            'create' => 'admin.categories.create',
            'store' => 'admin.categories.store',
            'show' => 'admin.categories.show',
            'edit' => 'admin.categories.edit',
            'update' => 'admin.categories.update',
            'destroy' => 'admin.categories.destroy',
        ]);

        Route::resource('/admin/products', ProductController::class)->names([
            'index' => 'admin.products.index',
            'create' => 'admin.products.create',
            'store' => 'admin.products.store',
            'show' => 'admin.products.show',
            'edit' => 'admin.products.edit',
            'update' => 'admin.products.update',
            'destroy' => 'admin.products.destroy',
        ]);

        Route::resource('/admin/orders', OrderController::class)->names([
            'index' => 'admin.orders.index',
            'create' => 'admin.orders.create',
            'store' => 'admin.orders.store',
            'show' => 'admin.orders.show',
            'edit' => 'admin.orders.edit',
            'update' => 'admin.orders.update',
            'destroy' => 'admin.orders.destroy',
        ]);
    });

    Route::middleware('user')->group(function () {
        Route::resource('wishlist', WishListController::class)->names([
            'index' => 'wishlist.index',
            'store' => 'wishlist.store',
            'update' => 'wishlist.update',
            'destroy' => 'wishlist.destroy',
        ]);
        Route::patch('/wishlist/{wishlist}/note', [WishListController::class, 'updateNote'])->name('wishlist.updateNote');
        Route::post('/wishlist/checkout-whatsapp', [CheckoutController::class, 'checkoutWhatsapp'])->name('wishlist.checkout.wa');
        Route::get('/pesanan-saya', [CheckoutController::class, 'myOrders'])->name('user.orders.index');
    });
});

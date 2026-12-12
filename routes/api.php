<?php

use App\Http\Controllers\Api\V1\Admin\BookController as AdminBookController;
use App\Http\Controllers\Api\V1\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\V1\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\V1\Admin\ReportController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\FavoriteController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1
|--------------------------------------------------------------------------
| Every response uses the unified envelope (App\Support\ApiResponse).
| Language: send "Accept-Language: ar|en".
*/

Route::prefix('v1')->name('v1.')->group(function () {

    // Authentication
    Route::prefix('auth')->name('auth.')->controller(AuthController::class)->group(function () {
        Route::middleware('throttle:auth')->group(function () {
            Route::post('register', 'register')->name('register');
            Route::post('login', 'login')->name('login');
        });

        Route::post('logout', 'logout')->middleware('auth:sanctum')->name('logout');
    });

    Route::middleware('auth:sanctum')->group(function () {

        // Profile (both roles)
        Route::prefix('profile')->name('profile.')->controller(ProfileController::class)->group(function () {
            Route::get('/', 'show')->name('show');
            Route::put('/', 'update')->name('update');
            Route::put('password', 'updatePassword')->name('password');
        });

        // Catalog (both roles)
        Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
        Route::apiResource('books', BookController::class)->only(['index', 'show']);

        // Notifications (both roles)
        Route::prefix('notifications')->name('notifications.')->controller(NotificationController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('unread-count', 'unreadCount')->name('unread-count');
            Route::patch('read-all', 'markAllAsRead')->name('read-all');
            Route::patch('{id}/read', 'markAsRead')->name('read');
        });

        // Borrower
        Route::middleware('role:borrower')->group(function () {
            Route::apiResource('orders', OrderController::class)->only(['index', 'store', 'show']);
            Route::patch('orders/{order}/confirm-receipt', [OrderController::class, 'confirmReceipt'])
                ->name('orders.confirm-receipt');

            Route::prefix('favorites')->name('favorites.')->controller(FavoriteController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('{book}', 'store')->name('store');
                Route::delete('{book}', 'destroy')->name('destroy');
            });
        });

        // Library owner
        Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
            Route::apiResource('categories', AdminCategoryController::class)->only(['store', 'update', 'destroy']);

            Route::apiResource('books', AdminBookController::class)->only(['store', 'update', 'destroy']);
            Route::patch('books/{book}/stock', [AdminBookController::class, 'updateStock'])->name('books.stock');

            Route::controller(AdminOrderController::class)->group(function () {
                Route::get('orders', 'index')->name('orders.index');
                Route::get('orders/{order}', 'show')->name('orders.show');
                Route::patch('orders/{order}/status', 'updateStatus')->name('orders.status');
                Route::patch('orders/{order}/payment-status', 'updatePaymentStatus')->name('orders.payment-status');
                Route::patch('order-items/{item}/return', 'returnItem')->name('order-items.return');
            });

            Route::prefix('reports')->name('reports.')->controller(ReportController::class)->group(function () {
                Route::get('summary', 'summary')->name('summary');
                Route::get('borrowed-books', 'borrowedBooks')->name('borrowed-books');
                Route::get('orders', 'orders')->name('orders');
                Route::get('top-books', 'topBooks')->name('top-books');
                Route::get('payments', 'payments')->name('payments');
            });
        });
    });
});

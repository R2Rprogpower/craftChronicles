<?php

declare(strict_types=1);

use App\Modules\HomeDelikates\Http\Controllers\AdminAuthController;
use App\Modules\HomeDelikates\Http\Controllers\AdminController;
use App\Modules\HomeDelikates\Http\Controllers\StorefrontController;
use App\Modules\HomeDelikates\Http\Middleware\EnsureHomeDelikatesAdmin;
use Illuminate\Support\Facades\Route;

Route::prefix('denisnch1')->name('home-delikates.')->group(function (): void {
    Route::get('/', [StorefrontController::class, 'index'])->name('storefront');
    Route::get('/images/{image}', [StorefrontController::class, 'image'])->name('product-images.show');
    Route::get('/api/catalog', [StorefrontController::class, 'catalog'])->name('catalog');
    Route::post('/api/orders', [StorefrontController::class, 'order'])->middleware('throttle:10,1')->name('orders.store');
    Route::post('/api/b2b', [StorefrontController::class, 'b2b'])->middleware('throttle:5,1')->name('b2b.store');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/login', [AdminAuthController::class, 'create'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');

        Route::middleware(EnsureHomeDelikatesAdmin::class)->group(function (): void {
            Route::get('/', [AdminController::class, 'index'])->name('index');
            Route::post('/logout', [AdminAuthController::class, 'destroy'])->name('logout');
            Route::post('/categories', [AdminController::class, 'storeCategory'])->name('categories.store');
            Route::patch('/categories/{category}', [AdminController::class, 'updateCategory'])->name('categories.update');
            Route::delete('/categories/{category}', [AdminController::class, 'destroyCategory'])->name('categories.destroy');
            Route::post('/attributes', [AdminController::class, 'storeAttribute'])->name('attributes.store');
            Route::delete('/attributes/{attribute}', [AdminController::class, 'destroyAttribute'])->name('attributes.destroy');
            Route::post('/products', [AdminController::class, 'storeProduct'])->name('products.store');
            Route::patch('/products/{product}', [AdminController::class, 'updateProduct'])->name('products.update');
            Route::delete('/products/{product}', [AdminController::class, 'destroyProduct'])->name('products.destroy');
            Route::patch('/orders/{order}', [AdminController::class, 'updateOrder'])->name('orders.update');
            Route::patch('/inquiries/{inquiry}', [AdminController::class, 'updateInquiry'])->name('inquiries.update');
        });
    });
});

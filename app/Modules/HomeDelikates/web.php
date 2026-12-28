<?php

declare(strict_types=1);

use App\Modules\HomeDelikates\Http\Controllers\AdminAuthController;
use App\Modules\HomeDelikates\Http\Controllers\AdminController;
use App\Modules\HomeDelikates\Http\Controllers\StorefrontController;
use App\Modules\HomeDelikates\Http\Middleware\EnsureHomeDelikatesAdmin;
use Illuminate\Support\Facades\Route;

Route::prefix('denisnch1')->name('home-delikates.')->group(function (): void {
    Route::get('/', [StorefrontController::class, 'index'])->name('storefront');
    Route::get('/categories/{slug}', [StorefrontController::class, 'category'])->name('categories.show');
    Route::get('/products/{slug}', [StorefrontController::class, 'product'])->name('products.show');
    Route::get('/sitemap.xml', [StorefrontController::class, 'sitemap'])->name('sitemap');
    Route::get('/robots.txt', [StorefrontController::class, 'robots'])->name('robots');
    Route::get('/up', [StorefrontController::class, 'health'])->name('health');
    Route::get('/images/{image}', [StorefrontController::class, 'image'])->name('product-images.show');
    Route::get('/api/catalog', [StorefrontController::class, 'catalog'])->name('catalog');
    Route::post('/api/orders', [StorefrontController::class, 'order'])->middleware('throttle:10,1')->name('orders.store');
    Route::post('/api/b2b', [StorefrontController::class, 'b2b'])->middleware('throttle:5,1')->name('b2b.store');
    Route::post('/api/callback-requests', [StorefrontController::class, 'callbackRequest'])->middleware('throttle:5,1')->name('callbacks.store');
    Route::get('/order/{publicId}', [StorefrontController::class, 'orderStatus'])->name('orders.status');
    Route::get('/legal/{document}', [StorefrontController::class, 'legal'])
        ->whereIn('document', ['contacts', 'privacy', 'delivery-payment', 'returns', 'offer'])
        ->name('legal.show');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/login', [AdminAuthController::class, 'create'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');

        Route::middleware(EnsureHomeDelikatesAdmin::class)->group(function (): void {
            Route::get('/', [AdminController::class, 'index'])->name('index');
            Route::post('/logout', [AdminAuthController::class, 'destroy'])->name('logout');
            Route::get('/orders', [AdminController::class, 'orders'])->name('orders.index');
            Route::get('/orders/{order}', [AdminController::class, 'showOrder'])->name('orders.show');
            Route::get('/products', [AdminController::class, 'products'])->name('products.index');
            Route::get('/products/create', [AdminController::class, 'createProduct'])->name('products.create');
            Route::get('/products/{product}/edit', [AdminController::class, 'editProduct'])->name('products.edit');
            Route::get('/categories', [AdminController::class, 'categories'])->name('categories.index');
            Route::get('/attributes', [AdminController::class, 'attributes'])->name('attributes.index');
            Route::get('/inquiries', [AdminController::class, 'inquiries'])->name('inquiries.index');
            Route::get('/callbacks', [AdminController::class, 'callbacks'])->name('callbacks.index');
            Route::get('/notifications', [AdminController::class, 'notifications'])->name('notifications.index');
            Route::get('/integrations', [AdminController::class, 'integrations'])->name('integrations.index');
            Route::get('/inventory', [AdminController::class, 'inventory'])->name('inventory.index');
            Route::get('/customers', [AdminController::class, 'customers'])->name('customers.index');
            Route::get('/claims', [AdminController::class, 'claims'])->name('claims.index');
            Route::get('/team', [AdminController::class, 'team'])->name('team.index');
            Route::get('/settings', [AdminController::class, 'settings'])->name('settings.index');
            Route::get('/audit', [AdminController::class, 'audit'])->name('audit.index');
            Route::post('/categories', [AdminController::class, 'storeCategory'])->name('categories.store');
            Route::patch('/categories/{category}', [AdminController::class, 'updateCategory'])->name('categories.update');
            Route::delete('/categories/{category}', [AdminController::class, 'destroyCategory'])->name('categories.destroy');
            Route::post('/attributes', [AdminController::class, 'storeAttribute'])->name('attributes.store');
            Route::delete('/attributes/{attribute}', [AdminController::class, 'destroyAttribute'])->name('attributes.destroy');
            Route::post('/products', [AdminController::class, 'storeProduct'])->name('products.store');
            Route::patch('/products/{product}', [AdminController::class, 'updateProduct'])->name('products.update');
            Route::delete('/products/{product}', [AdminController::class, 'destroyProduct'])->name('products.destroy');
            Route::patch('/orders/{order}', [AdminController::class, 'updateOrder'])->name('orders.update');
            Route::patch('/orders/{order}/weigh', [AdminController::class, 'weighOrder'])->name('orders.weigh');
            Route::patch('/inventory/{variant}', [AdminController::class, 'updateInventory'])->name('inventory.update');
            Route::patch('/customers/{customer}', [AdminController::class, 'updateCustomer'])->name('customers.update');
            Route::patch('/inquiries/{inquiry}', [AdminController::class, 'updateInquiry'])->name('inquiries.update');
            Route::patch('/callbacks/{callbackRequest}', [AdminController::class, 'updateCallback'])->name('callbacks.update');
            Route::patch('/integrations/{notificationChannel}', [AdminController::class, 'updateNotificationChannel'])->name('integrations.update');
        });
    });
});

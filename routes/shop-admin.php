<?php

use App\Http\Controllers\Admin\Shop\AttributeController;
use App\Http\Controllers\Admin\Shop\AttributeValueController;
use App\Http\Controllers\Admin\Shop\CategoryController;
use App\Http\Controllers\Admin\Shop\ProductAttributeController;
use App\Http\Controllers\Admin\Shop\OrderController;
use App\Http\Controllers\Admin\Shop\ProductController;
use App\Http\Controllers\Admin\Shop\ProductImageController;
use App\Http\Controllers\Admin\Shop\ProductVariantController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| روت‌های پنل ادمین فروشگاه
|--------------------------------------------------------------------------
|
| این فایل داخل گروه روت‌های ادمین (middleware role:admin، prefix admin_page، name admin.) در routes/web.php
| require میشه؛ پس همه‌ی آدرس‌ها /admin_page/shop/... و نام‌ها admin.shop.* هستن و خودکار زیر تست‌های دسترسی ادمین میرن.
| پارامترها عمداً بدون Route Model Binding هستن (مثل بقیه‌ی کنترلرهای ادمین)، تا میدلور دسترسی همیشه قبل از هر ۴۰۴ اجرا بشه.
|
*/

Route::prefix('shop')->name('shop.')->group(function () {

    // محصولات
    Route::resource('products', ProductController::class)->except(['show', 'destroy']);

    Route::prefix('products/{product}')->name('products.')->group(function () {
        Route::post('images', [ProductImageController::class, 'store'])->name('images.store');
        Route::post('images/{image}/main', [ProductImageController::class, 'setMain'])->name('images.main');
        Route::post('images/{image}/move', [ProductImageController::class, 'move'])->name('images.move');
        Route::delete('images/{image}', [ProductImageController::class, 'destroy'])->name('images.destroy');

        Route::put('attributes', [ProductAttributeController::class, 'update'])->name('attributes.update');

        Route::post('variants/generate', [ProductVariantController::class, 'generate'])->name('variants.generate');
        Route::put('variants', [ProductVariantController::class, 'update'])->name('variants.update');
    });

    // دسته‌بندی‌ها
    Route::resource('categories', CategoryController::class)->except(['show', 'destroy']);

    // ویژگی‌ها و مقدارهاشون
    Route::resource('attributes', AttributeController::class)->only(['index', 'store', 'edit', 'update']);

    Route::prefix('attributes/{attribute}/values')->name('attributes.values.')->group(function () {
        Route::post('/', [AttributeValueController::class, 'store'])->name('store');
        Route::put('{value}', [AttributeValueController::class, 'update'])->name('update');
        Route::delete('{value}', [AttributeValueController::class, 'destroy'])->name('destroy');
    });

    // سفارش‌ها. شماره‌ی سفارش عددیه و عمداً route model binding نداره (نگاه کن به OrderController)
    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('/', [OrderController::class, 'index'])->name('index');

        Route::prefix('{order}')->where(['order' => '[0-9]+'])->group(function () {
            Route::get('/', [OrderController::class, 'show'])->name('show');
            Route::post('status', [OrderController::class, 'changeStatus'])->name('status');
            Route::post('ship', [OrderController::class, 'ship'])->name('ship');
            Route::put('tracking', [OrderController::class, 'updateTracking'])->name('tracking');
            Route::post('notes', [OrderController::class, 'addNote'])->name('notes.store');
            Route::post('review', [OrderController::class, 'resolveReview'])->name('review.resolve');
        });
    });
});

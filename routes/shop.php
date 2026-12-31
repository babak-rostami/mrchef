<?php

use App\Http\Controllers\Frontend\Shop\CartController;
use App\Http\Controllers\Frontend\Shop\CatalogController;
use App\Http\Controllers\Frontend\Shop\CheckoutController;
use App\Http\Controllers\Frontend\Shop\OrderController;
use App\Http\Controllers\Frontend\Shop\PaymentController;
use App\Http\Middleware\Shop\EnsureShopEnabled;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ویترین و خرید فروشگاه (سمت مشتری)
|--------------------------------------------------------------------------
| از routes/web.php با require فراخوانی میشه (نگاه کن به docs/shop-integration.md).
| میدلور «user» همون UserMiddleware پروژه‌ست: مهمان به خانه می‌ره (درخواست AJAX → ۴۰۱).
| EnsureShopEnabled با نام کلاس استفاده میشه؛ عمداً روی Callback درگاه و صفحه‌ی نتیجه نیست.
*/

Route::prefix('shop')->name('shop.')->group(function () {
    Route::get('/', [CatalogController::class, 'index'])->name('index');
    Route::get('category/{slug}', [CatalogController::class, 'category'])->name('category');
    Route::get('products/{slug}', [CatalogController::class, 'product'])->name('product');

    // سبد خرید (مهمان هم می‌تونه)
    Route::get('cart', [CartController::class, 'show'])->name('cart.show');
    Route::patch('cart/items/{item}', [CartController::class, 'update'])->whereNumber('item')->name('cart.update');
    Route::delete('cart/items/{item}', [CartController::class, 'destroy'])->whereNumber('item')->name('cart.remove');

    Route::middleware(EnsureShopEnabled::class)->group(function () {
        Route::post('cart/items', [CartController::class, 'store'])->middleware('throttle:60,1')->name('cart.add');
        Route::get('checkout', [CheckoutController::class, 'show'])->name('checkout.show');

        Route::middleware('user')->group(function () {
            Route::post('checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
            Route::post('payment/start/{order}', [PaymentController::class, 'start'])->middleware('throttle:10,1')->name('payment.start');
        });
    });

    // بازگشت از درگاه: نیازی به لاگین نداره (نتیجه با Verify سمت سرور تعیین میشه)
    Route::get('payment/callback/{gateway}', [PaymentController::class, 'callback'])->middleware('throttle:60,1')->name('payment.callback');
    Route::get('payment/result/{order}', [PaymentController::class, 'result'])->middleware('user')->name('payment.result');
});

// «سفارش‌های من» توی داشبورد کاربر
Route::middleware('user')->prefix('dashboard/orders')->name('dashboard.orders.')->group(function () {
    Route::get('/', [OrderController::class, 'index'])->name('index');
    Route::get('/{order}', [OrderController::class, 'show'])->name('show');
});

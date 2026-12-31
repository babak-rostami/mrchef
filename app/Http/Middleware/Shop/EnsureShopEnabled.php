<?php

namespace App\Http\Middleware\Shop;

use App\Enums\Shop\ShopSettingKey;
use App\Services\Shop\ShopSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * وقتی ادمین فروشگاه رو «غیرفعال» کرده، افزودن به سبد، تسویه‌حساب و شروع پرداخت بسته‌ست.
 * عمداً روی Callback درگاه و صفحه‌ی نتیجه گذاشته نمیشه: پرداختِ در جریان باید همیشه تکمیل بشه.
 * بدون alias استفاده میشه (با نام کلاس توی routes/shop.php)، پس bootstrap/app.php تغییری نمی‌کنه.
 */
class EnsureShopEnabled
{
    public function __construct(private ShopSettings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->settings->bool(ShopSettingKey::ShopEnabled)) {
            return $next($request);
        }

        $message = trans('shop.errors.shop_disabled', [], 'fa');

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 503);
        }

        return redirect()->route('shop.index')->with('error', $message);
    }
}

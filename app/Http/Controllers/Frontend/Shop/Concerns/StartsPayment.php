<?php

namespace App\Http\Controllers\Frontend\Shop\Concerns;

use App\Exceptions\Shop\ShopException;
use App\Models\Shop\Order;
use App\Services\Shop\PaymentService;
use Illuminate\Http\RedirectResponse;

/**
 * شروع پرداخت یک سفارش و رفتن به درگاه. هم بعد از ثبت سفارش (تسویه‌حساب) و هم برای «پرداخت مجدد» استفاده میشه.
 * اگه هیچ درگاهی آماده نباشه یا شروع پرداخت خطا بده، مشتری به صفحه‌ی سفارشش میره؛ سفارش از بین نرفته و
 * تا پایان مهلت رزرو می‌تونه دوباره پرداخت کنه.
 */
trait StartsPayment
{
    protected function redirectToGateway(Order $order, PaymentService $payments): RedirectResponse
    {
        $gateway = $payments->defaultGateway();

        if ($gateway === null) {
            return redirect()->route('dashboard.orders.show', $order)
                ->with('error', trans('shop.errors.payment_unavailable', [], 'fa'));
        }

        try {
            $result = $payments->start($order, $gateway, route('shop.payment.callback', $gateway->value));
        } catch (ShopException $e) {
            return redirect()->route('dashboard.orders.show', $order)->with('error', $e->getMessage());
        }

        return redirect()->away($result->redirectUrl);
    }
}

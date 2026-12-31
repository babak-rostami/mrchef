<?php

namespace App\Http\Controllers\Frontend\Shop;

use App\Enums\Shop\ShopSettingKey;
use App\Exceptions\Shop\ShopException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Frontend\Shop\Concerns\StartsPayment;
use App\Http\Requests\shop\CheckoutRequest;
use App\Models\Shop\Order;
use App\Services\Shop\CartService;
use App\Services\Shop\OrderService;
use App\Services\Shop\PaymentService;
use App\Services\Shop\PricingService;
use App\Services\Shop\ShopSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * تسویه‌حساب. مهمان هم صفحه رو می‌بینه (با دکمه‌ی ورود که مودال لاگین رو باز می‌کنه)؛ بعد از ورود موفق
 * صفحه رفرش میشه و سبد مهمان خودکار با سبد کاربر ادغام شده (MergeGuestCart)، پس چیزی از دست نمیره.
 * ثبت سفارش فقط برای کاربر لاگین‌شده‌ست.
 */
class CheckoutController extends Controller
{
    use StartsPayment;

    public function __construct(
        private CartService $cart,
        private ShopSettings $settings,
    ) {}

    public function show(PricingService $pricing): View|RedirectResponse
    {
        $summary = $this->cart->summary();

        if ($summary->isEmpty()) {
            return redirect()->route('shop.cart.show')->with('info', trans('shop.errors.empty_cart', [], 'fa'));
        }

        return view('frontend.shop.checkout', [
            'summary' => $summary,
            'totals' => $pricing->totals($summary),
            'user' => auth()->user(),
            'checkoutToken' => (string) Str::uuid(),
            'shopEnabled' => $this->settings->bool(ShopSettingKey::ShopEnabled),
            'shippingTerms' => $this->settings->string(ShopSettingKey::ShippingTerms),
        ]);
    }

    public function store(CheckoutRequest $request, OrderService $orders, PaymentService $payments): RedirectResponse
    {
        $data = $request->toData();

        // ارسال دوباره‌ی همون فرم بعد از ثبت موفق (رفرش، دابل‌کلیک): سبد دیگه خالیه ولی سفارش ثبت شده؛
        // مشتری به صفحه‌ی همون سفارش میره (نه پرداخت تازه) و از اونجا می‌تونه پرداخت کنه.
        if ($existing = $orders->findByToken($request->user(), $data->checkoutToken)) {
            return redirect()->route('dashboard.orders.show', $existing)
                ->with('info', trans('shop.storefront.order_exists', [], 'fa'));
        }

        $cart = $this->cart->current();

        if ($cart === null || $cart->items()->doesntExist()) {
            return redirect()->route('shop.cart.show')->with('info', trans('shop.errors.empty_cart', [], 'fa'));
        }

        try {
            $order = $orders->place($request->user(), $cart, $data);
        } catch (ShopException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return $this->redirectToGateway($order, $payments);
    }
}

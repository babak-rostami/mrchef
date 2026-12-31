<?php

namespace App\Http\Controllers\Frontend\Shop;

use App\Enums\Shop\ShopSettingKey;
use App\Exceptions\Shop\ShopException;
use App\Http\Controllers\Controller;
use App\Http\Requests\shop\AddToCartRequest;
use App\Http\Requests\shop\UpdateCartItemRequest;
use App\Services\Shop\CartService;
use App\Services\Shop\PricingService;
use App\Services\Shop\ShopSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** سبد خرید (مهمان با کوکی، کاربر با حساب). قیمت هیچ‌وقت از کاربر گرفته نمیشه. */
class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function show(PricingService $pricing, ShopSettings $settings): View
    {
        $summary = $this->cart->summary();

        return view('frontend.shop.cart', [
            'summary' => $summary,
            'totals' => $pricing->totals($summary),
            'shopEnabled' => $settings->bool(ShopSettingKey::ShopEnabled),
        ]);
    }

    public function store(AddToCartRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->cart->add((int) $data['product_id'], isset($data['variant_id']) ? (int) $data['variant_id'] : null, (int) $data['quantity']);
        } catch (ShopException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('shop.cart.show')->with('success', trans('shop.storefront.added_to_cart', [], 'fa'));
    }

    public function update(UpdateCartItemRequest $request, int $item): RedirectResponse
    {
        try {
            $this->cart->updateQuantity($item, (int) $request->validated('quantity'));
        } catch (ShopException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', trans('shop.storefront.cart_updated', [], 'fa'));
    }

    public function destroy(int $item): RedirectResponse
    {
        $this->cart->remove($item);

        return back()->with('success', trans('shop.storefront.cart_item_removed', [], 'fa'));
    }
}

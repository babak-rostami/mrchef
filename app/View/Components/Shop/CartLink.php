<?php

namespace App\View\Components\Shop;

use App\Services\Shop\CartService;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * لینک سبد خرید با شمارنده‌ی اقلام (برای هدر سایت): <x-shop.cart-link />
 * فقط یک کوئری ساده می‌زنه و اگه سبدی نباشه شمارنده نشون نمیده.
 */
class CartLink extends Component
{
    public int $count;

    public function __construct(CartService $cart)
    {
        $this->count = (int) $cart->current()?->items()->sum('quantity');
    }

    public function render(): View
    {
        return view('components.shop.cart-link');
    }
}

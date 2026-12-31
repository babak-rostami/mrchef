<?php

namespace App\Listeners\Shop;

use App\Models\User;
use App\Services\Shop\CartService;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Cookie;
use Throwable;

/**
 * بعد از ورود یا ثبت‌نام (هر دو رویداد Login رو منتشر می‌کنن) سبد مهمان با سبد کاربر ادغام میشه.
 * خطا توی ادغام هیچ‌وقت نباید ورود کاربر رو خراب کنه.
 */
class MergeGuestCart
{
    public function __construct(private CartService $cart) {}

    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $cookie = config('shop.cart.cookie');

        try {
            $this->cart->mergeGuestCartInto($event->user, request()->cookie($cookie));
            Cookie::queue(Cookie::forget($cookie));
        } catch (Throwable $e) {
            report($e);
        }
    }
}

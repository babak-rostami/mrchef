<?php

namespace App\Support\Shop;

/**
 * تنها محل تبدیل و نمایش پول. همه‌ی مبلغ‌ها توی دیتابیس «تومان» (عدد صحیح) هستن؛
 * ریال فقط موقع حرف زدن با درگاه پرداخت ساخته میشه.
 */
final class Money
{
    public static function toRial(int $toman): int
    {
        return $toman * self::multiplier();
    }

    public static function toToman(int $rial): int
    {
        return intdiv($rial, self::multiplier());
    }

    /** مثلاً 1250000 → "1,250,000" (ارقام لاتین، مثل بقیه‌ی سایت) */
    public static function format(int $toman): string
    {
        return number_format($toman);
    }

    /** مثلاً "1,250,000 تومان" */
    public static function formatWithLabel(int $toman): string
    {
        return self::format($toman) . ' ' . config('shop.currency.label');
    }

    private static function multiplier(): int
    {
        return max(1, (int) config('shop.currency.rial_multiplier'));
    }
}

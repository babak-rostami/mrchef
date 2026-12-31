<?php

namespace App\Support\Shop;

/** تبدیل ارقام فارسی/عربی به انگلیسی (برای ورودی‌هایی مثل کد پستی و شماره رهگیری). */
final class Digits
{
    /** «۱٬۲۵۰٬۰۰۰» یا «1,250,000» → «1250000» (برای فیلدهای مبلغ و تعداد) */
    public static function clean(string $value): string
    {
        return preg_replace('/[\s,٬،]/u', '', self::toEnglish($value)) ?? '';
    }

    public static function toEnglish(string $value): string
    {
        return strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }
}

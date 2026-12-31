<?php

namespace App\Support\Shop;

/**
 * قوانین اعتبارسنجیِ مشترک فروشگاه؛ هر Form Request از همین‌ها استفاده می‌کنه تا قانون یک جا تعریف بشه.
 */
final class ShopRules
{
    public const MOBILE_PATTERN = '/^09\d{9}$/';

    public const TRACKING_CODE_PATTERN = '/^[A-Za-z0-9._-]+$/';

    public const TRACKING_CODE_MAX = 64;

    public const SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public const MAX_PRICE = 2000000000;

    public const MAX_STOCK = 1000000;

    /** @return list<string> */
    public static function slug(): array
    {
        return ['required', 'string', 'min:2', 'max:120', 'regex:' . self::SLUG_PATTERN];
    }

    /** @return list<string> */
    public static function price(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'integer', 'min:1', 'max:' . self::MAX_PRICE];
    }

    /** قیمت تخفیف باید از قیمت اصلیِ همان ردیف کمتر باشد */
    /** @return list<string> */
    public static function salePrice(string $priceField = 'price'): array
    {
        return ['nullable', 'integer', 'min:1', 'max:' . self::MAX_PRICE, 'lt:' . $priceField];
    }

    /** @return list<string> */
    public static function stock(bool $required = false): array
    {
        return [$required ? 'required' : 'nullable', 'integer', 'min:0', 'max:' . self::MAX_STOCK];
    }

    /** @return list<string> */
    public static function mobile(): array
    {
        return ['required', 'string', 'regex:' . self::MOBILE_PATTERN];
    }

    /** @return list<string> */
    public static function postalCode(): array
    {
        return ['nullable', 'digits:10'];
    }

    /** @return list<string> */
    public static function trackingCode(): array
    {
        return ['nullable', 'string', 'max:' . self::TRACKING_CODE_MAX, 'regex:' . self::TRACKING_CODE_PATTERN];
    }

    /** @return list<string> */
    public static function cartQuantity(int $min = 1): array
    {
        return ['required', 'integer', 'min:' . $min, 'max:' . (int) config('shop.cart.max_line_quantity')];
    }
}

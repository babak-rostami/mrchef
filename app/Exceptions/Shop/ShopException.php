<?php

namespace App\Exceptions\Shop;

use RuntimeException;

/**
 * خطای قانون تجاری فروشگاه (موجودی کافی نیست، تغییر وضعیت مجاز نیست، ...). پیامش فارسی و امن برای نمایش
 * به کاربره و از lang/fa/shop.php (errors) میاد؛ کنترلرها فقط همین پیام رو نشون میدن.
 */
class ShopException extends RuntimeException
{
    public function __construct(public readonly string $errorKey, string $message)
    {
        parent::__construct($message);
    }

    /** @param array<string, scalar> $replace */
    public static function make(string $key, array $replace = []): self
    {
        return new self($key, trans("shop.errors.{$key}", $replace, 'fa'));
    }
}

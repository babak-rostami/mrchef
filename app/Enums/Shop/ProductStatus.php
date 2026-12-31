<?php

namespace App\Enums\Shop;

enum ProductStatus: int
{
    case Draft = 0;
    case Published = 1;
    case Inactive = 2;

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'پیش‌نویس',
            self::Published => 'منتشرشده',
            self::Inactive => 'غیرفعال',
        };
    }

    /** کلاس بج: components.helper.badge */
    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'light',
            self::Published => 'success',
            self::Inactive => 'danger',
        };
    }
}

<?php

namespace App\Enums\Shop;

/** جهت جابه‌جایی تصویر محصول توی گالری. */
enum MoveDirection: string
{
    case Up = 'up';
    case Down = 'down';

    /** جابه‌جایی نسبت به جایگاه فعلی: بالا = −۱ */
    public function offset(): int
    {
        return match ($this) {
            self::Up => -1,
            self::Down => 1,
        };
    }
}

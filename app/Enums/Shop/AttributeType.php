<?php

namespace App\Enums\Shop;

/**
 * نوع ویژگی محصول. مقدارهای هر ویژگی (۵۰۰ میل، قهوه‌ای، ...) داینامیکن و توی دیتابیس مدیریت میشن، نه اینجا.
 */
enum AttributeType: string
{
    /** مشتری موقع خرید انتخاب می‌کنه (حجم، رنگ، بسته‌بندی) */
    case Variant = 'variant';

    /** فقط برای اطلاع نمایش داده میشه (کشور سازنده، برند) */
    case Info = 'info';

    public function label(): string
    {
        return match ($this) {
            self::Variant => 'انتخابی (مشتری انتخاب می‌کند)',
            self::Info => 'اطلاعاتی (فقط نمایش)',
        };
    }
}

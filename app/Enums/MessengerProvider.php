<?php

namespace App\Enums;

/**
 * پیام‌رسان‌های پشتیبانی‌شده برای اعلان.
 * برای اضافه‌کردن یه پیام‌رسان جدید: یه case اینجا + یه سرویس (BotServiceInterface)
 * + یه خط توی MessengerManager.
 */
enum MessengerProvider: string
{
    case Telegram = 'telegram';
    case Bale = 'bale';

    /** نام فارسی برای نمایش در رابط کاربری و پیام‌ها */
    public function label(): string
    {
        return match ($this) {
            self::Telegram => 'تلگرام',
            self::Bale => 'بله',
        };
    }
}

<?php

namespace App\Enums\Shop;

/** درگاه‌های پرداخت. درگاه جدید: یک case اینجا + یک کلاس Gateway + یک خط توی PaymentGatewayFactory. */
enum PaymentGateway: string
{
    case Zarinpal = 'zarinpal';

    public function label(): string
    {
        return match ($this) {
            self::Zarinpal => 'زرین‌پال',
        };
    }

    /** کلید تنظیماتِ فعال/غیرفعال بودن این درگاه توی پنل ادمین */
    public function enabledSetting(): ShopSettingKey
    {
        return match ($this) {
            self::Zarinpal => ShopSettingKey::ZarinpalEnabled,
        };
    }
}

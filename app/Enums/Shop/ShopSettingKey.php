<?php

namespace App\Enums\Shop;

/**
 * تنها منبع کلیدهای «تنظیمات قابل‌مدیریت توسط ادمین»، نوع و مقدار پیش‌فرض هر کدوم.
 * مقدارها توی جدول shop_settings ذخیره و با ShopSettings خونده میشن.
 */
enum ShopSettingKey: string
{
    case StoreName = 'store_name';
    case ShopEnabled = 'shop_enabled';
    case ShippingCost = 'shipping_cost';
    case FreeShippingEnabled = 'free_shipping_enabled';
    case FreeShippingThreshold = 'free_shipping_threshold';
    case ZarinpalEnabled = 'zarinpal_enabled';
    case ShippingTerms = 'shipping_terms';
    case SupportInfo = 'support_info';

    public function label(): string
    {
        return match ($this) {
            self::StoreName => 'نام فروشگاه',
            self::ShopEnabled => 'فروشگاه فعال باشد',
            self::ShippingCost => 'هزینه ارسال (تومان)',
            self::FreeShippingEnabled => 'ارسال رایگان فعال باشد',
            self::FreeShippingThreshold => 'حداقل مبلغ خرید برای ارسال رایگان (تومان)',
            self::ZarinpalEnabled => 'درگاه زرین‌پال فعال باشد',
            self::ShippingTerms => 'توضیحات شرایط ارسال',
            self::SupportInfo => 'اطلاعات تماس و پشتیبانی',
        };
    }

    public function type(): ShopSettingType
    {
        return match ($this) {
            self::StoreName => ShopSettingType::String,
            self::ShippingTerms, self::SupportInfo => ShopSettingType::Text,
            self::ShippingCost, self::FreeShippingThreshold => ShopSettingType::Integer,
            self::ShopEnabled, self::FreeShippingEnabled, self::ZarinpalEnabled => ShopSettingType::Boolean,
        };
    }

    public function default(): string|int|bool
    {
        return match ($this) {
            self::StoreName => 'فروشگاه آشپزی با بهنام',
            self::ShopEnabled, self::ZarinpalEnabled => true,
            self::FreeShippingEnabled => false,
            self::ShippingCost, self::FreeShippingThreshold => 0,
            self::ShippingTerms, self::SupportInfo => '',
        };
    }

    /** مقدار خام دیتابیس (متن) → مقدار تایپ‌دار */
    public function cast(?string $raw): string|int|bool
    {
        if ($raw === null) {
            return $this->default();
        }

        return match ($this->type()) {
            ShopSettingType::Integer => (int) $raw,
            ShopSettingType::Boolean => $raw === '1',
            default => $raw,
        };
    }

    /** مقدار تایپ‌دار → متن برای ذخیره */
    public function serialize(string|int|bool $value): string
    {
        return match ($this->type()) {
            ShopSettingType::Boolean => $value ? '1' : '0',
            default => (string) $value,
        };
    }
}

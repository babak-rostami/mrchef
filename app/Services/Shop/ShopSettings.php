<?php

namespace App\Services\Shop;

use App\Enums\Shop\ShopSettingKey;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * خواندن/نوشتن «تنظیمات قابل‌مدیریت توسط ادمین» (جدول shop_settings).
 * کلیدها، نوع و مقدار پیش‌فرضشون توی ShopSettingKey تعریف شدن؛ مقدارِ ثبت‌نشده = پیش‌فرض.
 */
final class ShopSettings
{
    private const CACHE_KEY = 'shop:settings';

    public function get(ShopSettingKey $key): string|int|bool
    {
        return $key->cast($this->stored()[$key->value] ?? null);
    }

    public function string(ShopSettingKey $key): string
    {
        return (string) $this->get($key);
    }

    public function int(ShopSettingKey $key): int
    {
        return (int) $this->get($key);
    }

    public function bool(ShopSettingKey $key): bool
    {
        return (bool) $this->get($key);
    }

    public function set(ShopSettingKey $key, string|int|bool $value): void
    {
        DB::table('shop_settings')->upsert(
            [['key' => $key->value, 'value' => $key->serialize($value), 'created_at' => now(), 'updated_at' => now()]],
            ['key'],
            ['value', 'updated_at']
        );

        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, string|null> */
    private function stored(): array
    {
        return Cache::rememberForever(
            self::CACHE_KEY,
            fn () => DB::table('shop_settings')->pluck('value', 'key')->all()
        );
    }
}

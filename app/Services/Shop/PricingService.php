<?php

namespace App\Services\Shop;

use App\DTOs\Shop\CartSummaryData;
use App\DTOs\Shop\OrderTotalsData;
use App\Enums\Shop\ShopSettingKey;

/**
 * تنها محل محاسبه‌ی قیمت نهایی، درصد تخفیف و هزینه ارسال. هیچ جای دیگه‌ای (کنترلر، Blade، JS) قیمت حساب نمی‌کنه.
 */
final class PricingService
{
    public function __construct(private ShopSettings $settings) {}

    /** قیمت تخفیف فقط وقتی اعمال میشه که مثبت و کمتر از قیمت اصلی باشه؛ وگرنه قیمت اصلی. */
    public function finalPrice(int $price, ?int $salePrice): int
    {
        return $this->hasDiscount($price, $salePrice) ? $salePrice : $price;
    }

    public function hasDiscount(int $price, ?int $salePrice): bool
    {
        return $salePrice !== null && $salePrice > 0 && $salePrice < $price;
    }

    public function discountPercent(int $regularPrice, int $finalPrice): int
    {
        if ($regularPrice <= 0 || $finalPrice >= $regularPrice) {
            return 0;
        }

        return (int) round(($regularPrice - $finalPrice) / $regularPrice * 100);
    }

    /** @param int $payableSubtotal مبلغ بعد از تخفیف و قبل از ارسال */
    public function shippingCost(int $payableSubtotal): int
    {
        if ($payableSubtotal <= 0) {
            return 0;
        }

        if (
            $this->settings->bool(ShopSettingKey::FreeShippingEnabled)
            && $payableSubtotal >= $this->settings->int(ShopSettingKey::FreeShippingThreshold)
        ) {
            return 0;
        }

        return $this->settings->int(ShopSettingKey::ShippingCost);
    }

    public function totals(CartSummaryData $cart): OrderTotalsData
    {
        return new OrderTotalsData(
            subtotal: $cart->subtotal(),
            discountTotal: $cart->discountTotal(),
            shippingCost: $this->shippingCost($cart->payableSubtotal()),
        );
    }
}

<?php

namespace App\Enums\Shop;

enum InventoryChangeType: string
{
    case Adjustment = 'adjustment';
    case OrderPaid = 'order_paid';
    case OrderCancelled = 'order_cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Adjustment => 'تغییر دستی',
            self::OrderPaid => 'کسر بابت سفارش پرداخت‌شده',
            self::OrderCancelled => 'بازگشت بابت لغو سفارش',
        };
    }
}

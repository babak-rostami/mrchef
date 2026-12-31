<?php

namespace App\Enums\Shop;

/** وضعیت پرداختِ «سفارش»؛ مستقل از وضعیت سفارش (OrderStatus) و از وضعیت هر تلاش پرداخت (PaymentStatus). */
enum OrderPaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case Failed = 'failed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'پرداخت‌نشده',
            self::Paid => 'پرداخت‌شده',
            self::Failed => 'پرداخت ناموفق',
            self::Refunded => 'بازگشت وجه',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Unpaid => 'warning',
            self::Paid => 'success',
            self::Failed => 'danger',
            self::Refunded => 'light',
        };
    }
}

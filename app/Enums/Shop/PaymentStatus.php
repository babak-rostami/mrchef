<?php

namespace App\Enums\Shop;

/** وضعیت «یک تلاش پرداخت» (ردیف shop_payments). */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'در انتظار',
            self::Paid => 'موفق',
            self::Failed => 'ناموفق',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Paid => 'success',
            self::Failed => 'danger',
        };
    }
}

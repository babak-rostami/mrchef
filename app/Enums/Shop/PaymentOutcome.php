<?php

namespace App\Enums\Shop;

/** نتیجه‌ی بازگشت مشتری از درگاه (صفحه‌ی /shop/payment/result بر اساس همین نمایش داده میشه). */
enum PaymentOutcome: string
{
    case Paid = 'paid';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    /** هنوز تکلیف پرداخت روشن نیست (درگاه جواب نداد یا بررسی دیگه‌ای در جریانه) */
    case Pending = 'pending';
    case NotFound = 'not_found';

    public function label(): string
    {
        return match ($this) {
            self::Paid => 'پرداخت با موفقیت انجام شد',
            self::Failed => 'پرداخت ناموفق بود',
            self::Cancelled => 'پرداخت لغو شد',
            self::Pending => 'در حال بررسی پرداخت',
            self::NotFound => 'پرداختی پیدا نشد',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Paid => 'success',
            self::Failed, self::Cancelled, self::NotFound => 'danger',
            self::Pending => 'warning',
        };
    }
}

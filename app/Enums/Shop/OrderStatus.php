<?php

namespace App\Enums\Shop;

/**
 * تنها منبع وضعیت‌های سفارش، قوانین جابه‌جایی بینشون و مراحل Timeline مشتری.
 * اگه وضعیت جدیدی لازم شد، فقط همین فایل (و مایگریشن‌ها اگه ستون محدودیت داشته باشه) عوض میشه.
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case ReadyToShip = 'ready_to_ship';
    case Shipped = 'shipped';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'در انتظار پرداخت',
            self::Paid => 'پرداخت‌شده',
            self::Confirmed => 'تأییدشده',
            self::Processing => 'در حال آماده‌سازی',
            self::ReadyToShip => 'آماده ارسال',
            self::Shipped => 'ارسال‌شده',
            self::Cancelled => 'لغوشده',
            self::Returned => 'مرجوع‌شده',
        };
    }

    /** کلاس بج: components.helper.badge (success | warning | danger | light) */
    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Cancelled, self::Returned => 'danger',
            default => 'success',
        };
    }

    /**
     * وضعیت‌هایی که از این وضعیت مجازه بهشون برگشت. سفارش از هر مرحله‌ی پیش از ارسال می‌تونه مستقیم
     * جلو بره (ادمین مجبور نیست مرحله‌ها رو یکی‌یکی بزنه) و تا قبل از ارسال قابل لغوه.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Paid, self::Cancelled],
            self::Paid => [self::Confirmed, self::Processing, self::ReadyToShip, self::Shipped, self::Cancelled],
            self::Confirmed => [self::Processing, self::ReadyToShip, self::Shipped, self::Cancelled],
            self::Processing => [self::ReadyToShip, self::Shipped, self::Cancelled],
            self::ReadyToShip => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Returned],
            self::Cancelled, self::Returned => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    /**
     * وضعیت‌هایی که ادمین از لیست کشویی انتخاب می‌کنه. «در انتظار پرداخت» و «پرداخت‌شده» فقط با خودِ پرداخت
     * عوض میشن، و «ارسال‌شده» فقط با دکمه‌ی «ثبت ارسال سفارش» (که شماره رهگیری هم می‌گیره).
     *
     * @return list<self>
     */
    public static function adminSelectable(): array
    {
        return [self::Confirmed, self::Processing, self::ReadyToShip, self::Cancelled, self::Returned];
    }

    // ───────────── Timeline مشتری ─────────────

    /** @return list<string> برچسب مرحله‌ها به ترتیب */
    public static function timelineLabels(): array
    {
        return ['ثبت سفارش', 'پرداخت موفق', 'تأیید سفارش', 'آماده‌سازی', 'ارسال‌شده'];
    }

    /** شماره‌ی مرحله‌ی فعلی توی Timeline؛ null برای سفارش لغو/مرجوع‌شده (مسیر عادی تموم شده) */
    public function timelineIndex(): ?int
    {
        return match ($this) {
            self::Pending => 0,
            self::Paid => 1,
            self::Confirmed => 2,
            self::Processing, self::ReadyToShip => 3,
            self::Shipped => 4,
            self::Cancelled, self::Returned => null,
        };
    }
}

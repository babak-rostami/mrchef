<?php

namespace App\Enums\Shop;

use App\Models\Shop\Order;
use Illuminate\Database\Eloquent\Builder;

/**
 * حالت‌های «نیازمند بررسی دستی» یک سفارش. هر حالت دو جا تعریف میشه و باید همیشه با هم هماهنگ بمونن:
 * appliesTo (روی یک سفارش) و applyTo (روی کوئری لیست). تست ReviewReasonTest هماهنگی‌شون رو چک می‌کنه.
 *
 * هیچ حالتی توی دیتابیس «ذخیره» نمیشه؛ از وضعیت‌های خودِ سفارش و پرداخت‌ها محاسبه میشه
 * (تنها چیزِ ذخیره‌شده، زمان «بررسی انجام شد»ـه: orders.review_resolved_at).
 */
enum ReviewReason: string
{
    /** برای یک سفارش دو بار پول گرفته شده (پرداخت دوم موفق بوده ولی بیش از یک پرداخت برای سفارش نشسته) */
    case DuplicatePayment = 'duplicate_payment';

    /** پول بعد از لغو (یا انقضا) سفارش گرفته شده؛ نیاز به بازگشت وجه یا بازگشایی سفارش */
    case PaymentAfterClose = 'payment_after_close';

    /** پرداخت موفق بوده ولی موجودی کم شده نبوده (کالا تموم شده)؛ نیاز به تصمیم ادمین */
    case StockShortage = 'stock_shortage';

    public function label(): string
    {
        return match ($this) {
            self::DuplicatePayment => 'پرداخت تکراری',
            self::PaymentAfterClose => 'پرداخت بعد از لغو',
            self::StockShortage => 'کمبود موجودی بعد از پرداخت',
        };
    }

    /** توضیح اقدامِ لازم برای ادمین */
    public function hint(): string
    {
        return match ($this) {
            self::DuplicatePayment => 'برای این سفارش بیش از یک پرداخت موفق ثبت شده. پرداخت اضافه رو از درگاه به مشتری برگردونید.',
            self::PaymentAfterClose => 'مشتری بعد از لغو یا انقضای سفارش پرداخت کرده. مبلغ رو برگردونید یا با مشتری هماهنگ کنید.',
            self::StockShortage => 'پرداخت انجام شده ولی موجودی کالا کافی نبوده. با مشتری هماهنگ کنید یا مبلغ رو برگردونید.',
        };
    }

    /** آیا این حالت روی «همین سفارش» برقراره؟ (برای نمایش نشان‌ها) */
    public function appliesTo(Order $order): bool
    {
        $paid = $order->payment_status === OrderPaymentStatus::Paid;

        return match ($this) {
            self::DuplicatePayment => $order->hasDuplicatePayment(),
            self::PaymentAfterClose => $paid && $order->status === OrderStatus::Cancelled,
            self::StockShortage => $paid
                && ! in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Returned], true)
                && $order->stock_state !== StockState::Deducted,
        };
    }

    /** همون شرط، روی کوئری لیست (برای فیلتر) */
    public function applyTo(Builder $query): Builder
    {
        return match ($this) {
            self::DuplicatePayment => $query->whereHas(
                'payments',
                fn (Builder $payments) => $payments->where('status', PaymentStatus::Paid->value)->whereNull('order_paid_key')
            ),
            self::PaymentAfterClose => $query
                ->where('payment_status', OrderPaymentStatus::Paid->value)
                ->where('status', OrderStatus::Cancelled->value),
            self::StockShortage => $query
                ->where('payment_status', OrderPaymentStatus::Paid->value)
                ->whereNotIn('status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value])
                ->where('stock_state', '!=', StockState::Deducted->value),
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $reason) => $reason->value, self::cases());
    }
}

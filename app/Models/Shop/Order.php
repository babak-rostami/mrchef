<?php

namespace App\Models\Shop;

use App\Enums\Shop\OrderPaymentStatus;
use App\Enums\Shop\OrderStatus;
use App\Enums\Shop\PaymentStatus;
use App\Enums\Shop\ReviewReason;
use App\Enums\Shop\StockState;
use App\Models\User;
use App\Policies\OrderPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[UsePolicy(OrderPolicy::class)]
class Order extends Model
{
    protected $table = 'shop_orders';

    /**
     * فقط اطلاعاتِ لحظه‌ی ثبت. وضعیت‌ها، شماره سفارش، شماره رهگیری و ... عمداً fillable نیستن
     * و فقط سرویس‌ها (با forceFill) عوضشون می‌کنن.
     */
    protected $fillable = [
        'user_id', 'checkout_token', 'recipient_name', 'recipient_mobile', 'address', 'postal_code',
        'customer_note', 'subtotal', 'discount_total', 'shipping_cost', 'total',
    ];

    protected $attributes = [
        'status' => OrderStatus::Pending->value,
        'payment_status' => OrderPaymentStatus::Unpaid->value,
        'stock_state' => StockState::None->value,
        'discount_total' => 0,
        'shipping_cost' => 0,
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => OrderPaymentStatus::class,
            'stock_state' => StockState::class,
            'order_number' => 'integer',
            'subtotal' => 'integer',
            'discount_total' => 'integer',
            'shipping_cost' => 'integer',
            'total' => 'integer',
            'reserved_until' => 'datetime',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'review_resolved_at' => 'datetime',
        ];
    }

    /** آدرس‌ها با شماره سفارش ساخته میشن (دسترسی با OrderPolicy فقط برای مالک) */
    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id')->orderBy('id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id')->orderBy('id');
    }

    /** یادداشت‌های داخلی ادمین؛ هیچ‌وقت به مشتری نشون داده نشه */
    public function notes(): HasMany
    {
        return $this->hasMany(OrderNote::class, 'order_id')->latest('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'order_id')->latest('id');
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class, 'order_id')->latestOfMany();
    }

    /** سفارش‌هایی که هنوز باید پردازش (تایید، آماده‌سازی، ارسال) بشن */
    public function scopeToProcess(Builder $query): Builder
    {
        return $query->whereIn('status', [
            OrderStatus::Paid->value,
            OrderStatus::Confirmed->value,
            OrderStatus::Processing->value,
            OrderStatus::ReadyToShip->value,
        ]);
    }

    /** سفارش‌هایی که یکی از حالت‌های ReviewReason رو دارن و هنوز «بررسی انجام شد» نخوردن */
    public function scopeNeedingReview(Builder $query): Builder
    {
        return $query->whereNull('review_resolved_at')->where(function (Builder $any) {
            foreach (ReviewReason::cases() as $reason) {
                $any->orWhere(fn (Builder $condition) => $reason->applyTo($condition));
            }
        });
    }

    /**
     * پرداخت موفقِ اضافه (order_paid_key خالی)؛ اگه لیست با withExists بارگذاری شده باشه همون مقدار استفاده میشه
     * تا برای هر سفارش کوئری جدا نخوره.
     */
    public function hasDuplicatePayment(): bool
    {
        if (array_key_exists('has_duplicate_payment', $this->attributes)) {
            return (bool) $this->attributes['has_duplicate_payment'];
        }

        return $this->payments->contains(
            fn (Payment $payment) => $payment->status === PaymentStatus::Paid && $payment->order_paid_key === null
        );
    }

    /**
     * حالت‌های نیازمند بررسیِ فعلی این سفارش. بعد از «بررسی انجام شد» خالیه.
     *
     * @return list<ReviewReason>
     */
    public function reviewReasons(): array
    {
        if ($this->review_resolved_at !== null) {
            return [];
        }

        return array_values(array_filter(ReviewReason::cases(), fn (ReviewReason $reason) => $reason->appliesTo($this)));
    }

    public function getItemsCountAttribute(): int
    {
        return (int) $this->items->sum('quantity');
    }

    /** هنوز می‌شه براش پرداخت شروع کرد؟ (مهلت رزرو و وضعیت درگاه توسط PaymentService بررسی میشه) */
    public function isPayable(): bool
    {
        return $this->status === OrderStatus::Pending && $this->payment_status !== OrderPaymentStatus::Paid;
    }

    /** تنها محل ثبت تاریخچه‌ی وضعیت (actorId = null یعنی سیستم/درگاه) */
    public function recordStatus(?OrderStatus $from, OrderStatus $to, ?int $actorId = null, ?string $note = null): OrderStatusHistory
    {
        return $this->histories()->create([
            'from_status' => $from,
            'to_status' => $to,
            'user_id' => $actorId,
            'note' => $note,
        ]);
    }
}

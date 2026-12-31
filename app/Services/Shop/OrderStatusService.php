<?php

namespace App\Services\Shop;

use App\DTOs\Shop\ShipOrderData;
use App\Enums\Shop\OrderPaymentStatus;
use App\Enums\Shop\OrderStatus;
use App\Events\Shop\OrderStatusChanged;
use App\Events\Shop\OrderTrackingUpdated;
use App\Exceptions\Shop\ShopException;
use App\Models\Shop\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * تنها محل تغییر وضعیت سفارش. قوانین جابه‌جایی توی OrderStatus تعریف شدن؛ این سرویس همون‌ها رو
 * اعمال می‌کنه، تاریخچه ثبت می‌کنه، موجودی رو (در لغو) برمی‌گردونه و رویداد منتشر می‌کنه.
 * اعلان‌ها (تلگرام/بله) به رویدادها گوش میدن و خطاشون هیچ‌وقت به این سرویس نمی‌رسه.
 */
final class OrderStatusService
{
    public function __construct(private InventoryService $inventory) {}

    /** @throws ShopException اگه این جابه‌جایی مجاز نباشه */
    public function transition(Order $order, OrderStatus $to, ?User $actor = null, ?string $note = null): Order
    {
        return $this->move($order, $to, $actor, $note);
    }

    /**
     * پرداخت تأیید شد: وضعیت «پرداخت‌شده»، وضعیت پرداخت و زمان پرداخت یک‌جا ثبت میشه.
     * فقط PaymentService (بعد از Verify موفق درگاه) صدا می‌زنه.
     *
     * @throws ShopException
     */
    public function markPaid(Order $order): Order
    {
        return $this->move($order, OrderStatus::Paid, null, null, [
            'payment_status' => OrderPaymentStatus::Paid,
            'paid_at' => now(),
        ]);
    }

    /**
     * ثبت ارسال: سفارش ارسال‌شده میشه، تاریخ ارسال خودکار ثبت میشه و شماره رهگیری (اختیاری) ذخیره میشه.
     *
     * @throws ShopException
     */
    public function ship(Order $order, ShipOrderData $data, ?User $actor = null): Order
    {
        $note = $data->trackingCode !== null
            ? trans('shop.history.shipped_with_tracking', ['code' => $data->trackingCode], 'fa')
            : null;

        return $this->move($order, OrderStatus::Shipped, $actor, $note, [
            'tracking_code' => $data->trackingCode,
            'shipped_at' => now(),
        ]);
    }

    /**
     * ثبت/ویرایش/حذف شماره رهگیری بعد از ارسال.
     *
     * @throws ShopException اگه سفارش هنوز ارسال نشده باشه
     */
    public function updateTracking(Order $order, ShipOrderData $data, ?User $actor = null): Order
    {
        $locked = DB::transaction(function () use ($order, $data, $actor) {
            $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== OrderStatus::Shipped) {
                throw ShopException::make('tracking_needs_shipped');
            }

            $locked->forceFill(['tracking_code' => $data->trackingCode])->save();

            $locked->recordStatus(
                OrderStatus::Shipped,
                OrderStatus::Shipped,
                $actor?->getKey(),
                $data->trackingCode !== null
                    ? trans('shop.history.tracking_updated', ['code' => $data->trackingCode], 'fa')
                    : trans('shop.history.tracking_cleared', [], 'fa')
            );

            return $locked;
        });

        OrderTrackingUpdated::dispatch($locked);

        return $locked;
    }

    /** @param array<string, mixed> $extra ستون‌هایی که همراه وضعیت ذخیره میشن (فقط از داخل این سرویس) */
    private function move(Order $order, OrderStatus $to, ?User $actor, ?string $note, array $extra = []): Order
    {
        [$locked, $from] = DB::transaction(function () use ($order, $to, $actor, $note, $extra) {
            $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $from->canTransitionTo($to)) {
                throw ShopException::make('invalid_transition', ['from' => $from->label(), 'to' => $to->label()]);
            }

            if ($to === OrderStatus::Cancelled) {
                $this->inventory->release($locked, $actor?->getKey());
                $locked->refresh();
            }

            $locked->forceFill($extra + ['status' => $to])->save();
            $locked->recordStatus($from, $to, $actor?->getKey(), $note);

            return [$locked, $from];
        });

        OrderStatusChanged::dispatch($locked, $from, $to);

        return $locked;
    }
}

<?php

namespace App\Console\Commands\Shop;

use App\Enums\Shop\OrderPaymentStatus;
use App\Enums\Shop\OrderStatus;
use App\Enums\Shop\StockState;
use App\Exceptions\Shop\ShopException;
use App\Models\Shop\Order;
use App\Services\Shop\OrderStatusService;
use Illuminate\Console\Command;

class ReleaseExpiredReservations extends Command
{
    protected $signature = 'shop:release-expired-reservations';

    protected $description = 'لغو سفارش‌های پرداخت‌نشده‌ی منقضی و آزادسازی موجودی رزروشده';

    public function handle(OrderStatusService $orders): int
    {
        $cutoff = now()->subMinutes((int) config('shop.checkout.expiry_grace_minutes'));
        $cancelled = 0;

        Order::query()
            ->where('status', OrderStatus::Pending->value)
            ->where('payment_status', '!=', OrderPaymentStatus::Paid->value)
            ->where('stock_state', StockState::Reserved->value)
            ->where('reserved_until', '<', $cutoff)
            ->eachById(function (Order $order) use ($orders, &$cancelled) {
                try {
                    $orders->transition(
                        $order,
                        OrderStatus::Cancelled,
                        null,
                        trans('shop.history.cancelled_unpaid', [], 'fa')
                    );
                    $cancelled++;
                } catch (ShopException $e) {
                    // وضعیت سفارش بین کوئری و اینجا عوض شده؛ مشکلی نیست
                    $this->warn("سفارش {$order->order_number} رد شد: {$e->getMessage()}");
                }
            });

        $this->info("{$cancelled} سفارش منقضی لغو شد.");

        return self::SUCCESS;
    }
}

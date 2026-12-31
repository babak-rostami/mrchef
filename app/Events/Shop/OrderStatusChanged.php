<?php

namespace App\Events\Shop;

use App\Enums\Shop\OrderStatus;
use App\Models\Shop\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** وضعیت سفارش عوض شد (شامل ارسال). Listenerهای اعلان روی همین سوار میشن. */
class OrderStatusChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Order $order,
        public OrderStatus $from,
        public OrderStatus $to,
    ) {}
}

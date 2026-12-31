<?php

namespace App\Events\Shop;

use App\Models\Shop\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** سفارش جدید ثبت شد (هنوز پرداخت نشده). بعد از commit تراکنش منتشر میشه. */
class OrderPlaced implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public Order $order) {}
}

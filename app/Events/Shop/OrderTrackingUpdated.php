<?php

namespace App\Events\Shop;

use App\Models\Shop\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** شماره رهگیریِ سفارشِ ارسال‌شده ثبت یا ویرایش شد. */
class OrderTrackingUpdated implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public Order $order) {}
}

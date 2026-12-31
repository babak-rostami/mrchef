<?php

namespace App\Policies;

use App\Models\Shop\Order;
use App\Models\User;

/**
 * مشتری فقط سفارش خودش رو می‌بینه (جلوگیری از IDOR)؛ مدیریت همه‌ی سفارش‌ها فقط با نقش ادمینه.
 */
class OrderPolicy
{
    /** لیست «سفارش‌های من» همیشه روی خودِ کاربر فیلتر میشه */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Order $order): bool
    {
        return (int) $order->user_id === (int) $user->getKey();
    }

    /** مشاهده و تغییر وضعیت همه‌ی سفارش‌ها، یادداشت داخلی، ثبت ارسال: can('manage', Order::class) */
    public function manage(User $user): bool
    {
        return $user->hasRole('admin');
    }
}

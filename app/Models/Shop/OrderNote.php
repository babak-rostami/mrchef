<?php

namespace App\Models\Shop;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** یادداشت داخلی ادمین روی سفارش؛ فقط توی پنل مدیریت دیده میشه. */
class OrderNote extends Model
{
    protected $table = 'shop_order_notes';

    protected $fillable = ['order_id', 'user_id', 'body'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

<?php

namespace App\Models\Shop;

use App\Enums\Shop\PaymentGateway;
use App\Enums\Shop\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** یک تلاش پرداخت. فقط PaymentService (با forceFill) می‌سازدش و وضعیتش رو عوض می‌کنه. */
class Payment extends Model
{
    protected $table = 'shop_payments';

    protected $attributes = ['status' => PaymentStatus::Pending->value];

    protected function casts(): array
    {
        return [
            'gateway' => PaymentGateway::class,
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'gateway_code' => 'integer',
            'meta' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}

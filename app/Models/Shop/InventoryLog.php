<?php

namespace App\Models\Shop;

use App\Enums\Shop\InventoryChangeType;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'shop_inventory_logs';

    protected $fillable = [
        'product_id', 'variant_id', 'order_id', 'user_id', 'type', 'quantity_change', 'stock_after', 'note',
    ];

    protected function casts(): array
    {
        return [
            'type' => InventoryChangeType::class,
            'quantity_change' => 'integer',
            'stock_after' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

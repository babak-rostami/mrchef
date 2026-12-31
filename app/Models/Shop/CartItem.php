<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $table = 'shop_cart_items';

    protected $fillable = ['cart_id', 'product_id', 'variant_id', 'line_key', 'quantity'];

    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    /** کلید یکتای قلم داخل سبد؛ محصول بدون تنوع: p5-v0 */
    public static function lineKey(int $productId, ?int $variantId): string
    {
        return "p{$productId}-v" . ($variantId ?? 0);
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class, 'cart_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }
}

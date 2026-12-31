<?php

namespace App\Models\Shop;

use App\Traits\Imageable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    use Imageable;

    protected $table = 'shop_product_images';

    protected $fillable = ['product_id', 'image', 'alt', 'is_main', 'sort_order'];

    protected function casts(): array
    {
        return ['is_main' => 'boolean', 'sort_order' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}

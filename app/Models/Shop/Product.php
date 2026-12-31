<?php

namespace App\Models\Shop;

use App\Enums\Shop\ProductStatus;
use App\Models\CkeditorImage;
use App\Services\Shop\PricingService;
use App\Observers\Shop\ProductObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[ObservedBy(ProductObserver::class)]
class Product extends Model
{
    use HasFactory;

    protected $table = 'shop_products';

    /** @see \App\Services\Editor\EditorService */
    public const EDITOR_FIELDS = [
        'description' => 'shop/product/editor',
    ];

    /**
     * reserved، ستون‌های خلاصه (min_price، in_stock، ...) و sales_count عمداً fillable نیستن:
     * فقط سرویس‌ها (InventoryService / ProductSummaryService) عوضشون می‌کنن.
     */
    protected $fillable = [
        'title', 'slug', 'short_description', 'description', 'status', 'has_variants',
        'price', 'sale_price', 'stock', 'sku', 'seo_title', 'seo_description',
    ];

    protected $attributes = [
        'status' => ProductStatus::Draft->value,
        'has_variants' => false,
        'stock' => 0,
        'reserved' => 0,
        'in_stock' => false,
        'sales_count' => 0,
    ];

    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'has_variants' => 'boolean',
            'in_stock' => 'boolean',
            'price' => 'integer',
            'sale_price' => 'integer',
            'stock' => 'integer',
            'reserved' => 'integer',
            'min_price' => 'integer',
            'min_regular_price' => 'integer',
            'sales_count' => 'integer',
        ];
    }

    public function scopePublished($query)
    {
        return $query->where('status', ProductStatus::Published->value);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'shop_category_product', 'product_id', 'category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function mainImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_main', true);
    }

    public function productAttributes(): HasMany
    {
        return $this->hasMany(ProductAttribute::class)->orderBy('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(Variant::class)->orderBy('sort_order')->orderBy('id');
    }

    public function editorImages(): MorphMany
    {
        return $this->morphMany(CkeditorImage::class, 'editorable');
    }

    public function getImageUrlAttribute(): string
    {
        return $this->mainImage?->image_url ?? $this->defaultImage();
    }

    public function getThumbUrlAttribute(): string
    {
        return $this->mainImage?->thumb_url ?? $this->defaultImage();
    }

    /** درصد تخفیف ارزان‌ترین گزینه‌ی محصول (برای کارت لیست) */
    public function getDiscountPercentAttribute(): int
    {
        if ($this->min_regular_price === null || $this->min_price === null) {
            return 0;
        }

        return app(PricingService::class)->discountPercent($this->min_regular_price, $this->min_price);
    }

    public function defaultImage(): string
    {
        return config('images.ftp_path') . '/files/icon/default-image.png';
    }
}

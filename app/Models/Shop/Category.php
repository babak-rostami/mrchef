<?php

namespace App\Models\Shop;

use App\Models\CkeditorImage;
use App\Observers\Shop\CategoryObserver;
use App\Traits\Imageable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** دسته‌بندی فروشگاه (جدا از دسته‌بندی رسپی‌ها). */
#[ObservedBy(CategoryObserver::class)]
class Category extends Model
{
    use HasFactory, Imageable;

    protected $table = 'shop_categories';

    /** @see \App\Services\Editor\EditorService */
    public const EDITOR_FIELDS = [
        'body' => 'shop/category/editor',
    ];

    protected $fillable = ['parent_id', 'name', 'slug', 'title', 'description', 'body', 'image', 'status', 'priority'];

    protected function casts(): array
    {
        return ['status' => 'integer', 'priority' => 'integer'];
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'shop_category_product', 'category_id', 'product_id');
    }

    public function editorImages(): MorphMany
    {
        return $this->morphMany(CkeditorImage::class, 'editorable');
    }

    public function defaultImage(): string
    {
        return config('images.ftp_path') . '/files/icon/default-category.png';
    }
}

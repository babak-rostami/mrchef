<?php

namespace App\Models\Shop;

use App\Enums\Shop\AttributeType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** ویژگی محصول (حجم، رنگ، بسته‌بندی، برند، ...) که ادمین می‌سازه. */
class Attribute extends Model
{
    use HasFactory;

    protected $table = 'shop_attributes';

    protected $fillable = ['name', 'slug', 'type', 'sort_order'];

    protected function casts(): array
    {
        return ['type' => AttributeType::class, 'sort_order' => 'integer'];
    }

    public function values(): HasMany
    {
        return $this->hasMany(AttributeValue::class)->orderBy('sort_order')->orderBy('id');
    }
}

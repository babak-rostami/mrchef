<?php

namespace App\Enums\Shop;

use Illuminate\Database\Eloquent\Builder;

/**
 * تنها منبع گزینه‌های مرتب‌سازی فروشگاه؛ برچسب، مقدار توی آدرس و منطق مرتب‌سازی همین‌جاست.
 * ستون‌های min_price و sales_count رو ProductSummaryService نگه می‌داره.
 */
enum ProductSort: string
{
    case Newest = 'newest';
    case Popular = 'popular';
    case PriceAsc = 'price_asc';
    case PriceDesc = 'price_desc';

    public function label(): string
    {
        return match ($this) {
            self::Newest => 'جدیدترین',
            self::Popular => 'پرفروش‌ترین',
            self::PriceAsc => 'ارزان‌ترین',
            self::PriceDesc => 'گران‌ترین',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $sort) => $sort->value, self::cases());
    }

    public function apply(Builder $query): Builder
    {
        return match ($this) {
            self::Newest => $query->orderByDesc('created_at'),
            self::Popular => $query->orderByDesc('sales_count')->orderByDesc('created_at'),
            self::PriceAsc => $query->orderBy('min_price')->orderByDesc('created_at'),
            self::PriceDesc => $query->orderByDesc('min_price')->orderByDesc('created_at'),
        };
    }
}

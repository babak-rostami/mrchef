<?php

namespace App\DTOs\Shop;

use App\Enums\Shop\ProductSort;
use App\Models\Shop\Category;

/** فیلترهای صفحه‌ی لیست محصولات فروشگاه (دسته، مرتب‌سازی و جستجو). */
final readonly class CatalogQueryData
{
    public function __construct(
        public ?Category $category = null,
        public ProductSort $sort = ProductSort::Newest,
        public string $search = '',
    ) {}
}

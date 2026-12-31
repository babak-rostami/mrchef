<?php

namespace App\Services\Shop;

use App\DTOs\Shop\CatalogQueryData;
use App\DTOs\Shop\ProductOptionGroupData;
use App\DTOs\Shop\ProductPageData;
use App\DTOs\Shop\ProductVariantOptionData;
use App\Enums\Shop\AttributeType;
use App\Models\Shop\AttributeValue;
use App\Models\Shop\Category;
use App\Models\Shop\Product;
use App\Models\Shop\ProductAttribute;
use App\Models\Shop\ProductImage;
use App\Models\Shop\Variant;
use App\Support\Shop\ListFilters;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * همه‌ی کوئری‌ها و آماده‌سازی داده‌ی «ویترین» (لیست، دسته‌ها، صفحه‌ی محصول).
 * کنترلرها فقط همین سرویس رو صدا می‌زنن و هیچ قیمتی خارج از PricingService حساب نمیشه.
 */
final class CatalogService
{
    public function __construct(private PricingService $pricing) {}

    /** @return Collection<int, Category> دسته‌های اصلیِ فعال همراه زیردسته‌های فعالشون */
    public function rootCategories(): Collection
    {
        return Category::query()
            ->active()
            ->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query->active()->orderBy('priority')->orderBy('id')])
            ->orderBy('priority')
            ->orderBy('id')
            ->get();
    }

    public function activeCategory(string $slug): ?Category
    {
        return Category::query()->active()->where('slug', $slug)->with('parent')->first();
    }

    /**
     * محصولات منتشرشده‌ی قابل‌نمایش. محصولی که هیچ گزینه‌ی قیمت‌دار ندارد (min_price خالی) نشون داده نمیشه،
     * و محصولات موجود قبل از ناموجودها میان.
     *
     * @return LengthAwarePaginator<int, Product>
     */
    public function listing(CatalogQueryData $filters): LengthAwarePaginator
    {
        $query = Product::query()
            ->published()
            ->whereNotNull('min_price')
            ->with('mainImage');

        if ($filters->category !== null) {
            $categoryIds = $this->categoryIdsWithChildren($filters->category);

            $query->whereHas('categories', fn ($categories) => $categories->whereIn('shop_categories.id', $categoryIds));
        }

        if ($filters->search !== '') {
            $query->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", ['%' . ListFilters::escapeLike(mb_strtolower($filters->search)) . '%']);
        }

        $query->orderByDesc('in_stock');

        return $filters->sort->apply($query)
            ->orderByDesc('id')
            ->paginate((int) config('shop.catalog.per_page'))
            ->withQueryString();
    }

    /** محصول با هر وضعیتی؛ اینکه چه کسی می‌تونه ببینه با کنترلره (ادمین پیش‌نمایش پیش‌نویس رو می‌بینه). */
    public function findBySlug(string $slug): ?Product
    {
        return Product::query()->where('slug', $slug)->first();
    }

    public function productPage(Product $product): ProductPageData
    {
        $product->load(['images', 'categories', 'productAttributes.attribute', 'productAttributes.value']);

        $variants = $product->has_variants ? $this->purchasableVariants($product) : [];

        [$minPrice, $maxPrice, $regularPrice, $available] = $variants === []
            ? $this->simpleFigures($product)
            : $this->variantFigures($variants);

        return new ProductPageData(
            product: $product,
            gallery: $this->gallery($product),
            optionGroups: $this->optionGroups($product),
            variants: $variants,
            infoAttributes: $this->infoAttributes($product),
            minPrice: $minPrice,
            maxPrice: $maxPrice,
            regularPrice: $regularPrice,
            discountPercent: $this->pricing->discountPercent($regularPrice, $minPrice),
            available: $available,
            preselectedVariantId: $this->preselected($variants),
        );
    }

    // ───────────── داخلی ─────────────

    /** @return list<int> */
    private function categoryIdsWithChildren(Category $category): array
    {
        return $category->children()->active()->pluck('id')->prepend($category->getKey())->map(fn ($id) => (int) $id)->all();
    }

    /** @return list<ProductImage> عکس اصلی اول */
    private function gallery(Product $product): array
    {
        return $product->images
            ->sortByDesc(fn (ProductImage $image) => $image->is_main ? 1 : 0)
            ->values()
            ->all();
    }

    /** @return list<ProductVariantOptionData> فقط ترکیب‌های فعال و قیمت‌دار */
    private function purchasableVariants(Product $product): array
    {
        return $product->variants()
            ->where('is_active', true)
            ->whereNotNull('price')
            ->with(['image', 'optionValues.attribute'])
            ->get()
            ->map(function (Variant $variant) {
                $regular = (int) $variant->price;
                $final = $this->pricing->finalPrice($regular, $variant->sale_price !== null ? (int) $variant->sale_price : null);

                return new ProductVariantOptionData(
                    id: (int) $variant->getKey(),
                    optionValueIds: $variant->optionValues
                        ->mapWithKeys(fn (AttributeValue $value) => [(int) $value->attribute_id => (int) $value->getKey()])
                        ->all(),
                    price: $final,
                    regularPrice: $regular,
                    discountPercent: $this->pricing->discountPercent($regular, $final),
                    available: $variant->available_stock,
                    imageUrl: $variant->image?->image_url,
                    sku: $variant->sku,
                );
            })
            ->values()
            ->all();
    }

    /** @return list<ProductOptionGroupData> فقط مقدارهایی که توی ترکیب‌های فعال و قیمت‌دار هستن */
    private function optionGroups(Product $product): array
    {
        if (! $product->has_variants) {
            return [];
        }

        $groups = [];

        $variants = $product->variants()
            ->where('is_active', true)
            ->whereNotNull('price')
            ->with('optionValues.attribute')
            ->get();

        foreach ($variants as $variant) {
            foreach ($variant->optionValues as $value) {
                $groups[$value->attribute_id]['attribute'] = $value->attribute;
                $groups[$value->attribute_id]['values'][$value->getKey()] = $value;
            }
        }

        uasort($groups, fn (array $a, array $b) => [$a['attribute']->sort_order, $a['attribute']->getKey()] <=> [$b['attribute']->sort_order, $b['attribute']->getKey()]);

        return array_values(array_map(function (array $group) {
            $values = collect($group['values'])
                ->sortBy(fn (AttributeValue $value) => [$value->sort_order, $value->getKey()])
                ->map(fn (AttributeValue $value) => ['id' => (int) $value->getKey(), 'value' => $value->value])
                ->values()
                ->all();

            return new ProductOptionGroupData((int) $group['attribute']->getKey(), $group['attribute']->name, $values);
        }, $groups));
    }

    /** @return list<array{name: string, value: string}> */
    private function infoAttributes(Product $product): array
    {
        return $product->productAttributes
            ->filter(fn (ProductAttribute $row) => $row->attribute?->type === AttributeType::Info)
            ->map(fn (ProductAttribute $row) => [
                'name' => $row->attribute->name,
                'value' => (string) ($row->value?->value ?? $row->value_text ?? ''),
            ])
            ->filter(fn (array $row) => $row['value'] !== '')
            ->values()
            ->all();
    }

    /** @return array{0: int, 1: int, 2: int, 3: int} [کمترین قیمت، بیشترین قیمت، قیمت اصلیِ ارزان‌ترین، موجودی قابل‌خرید] */
    private function simpleFigures(Product $product): array
    {
        if ($product->has_variants || $product->price === null) {
            return [0, 0, 0, 0];
        }

        $regular = (int) $product->price;
        $final = $this->pricing->finalPrice($regular, $product->sale_price !== null ? (int) $product->sale_price : null);

        return [$final, $final, $regular, max(0, (int) $product->stock - (int) $product->reserved)];
    }

    /**
     * @param  list<ProductVariantOptionData>  $variants
     * @return array{0: int, 1: int, 2: int, 3: int}
     */
    private function variantFigures(array $variants): array
    {
        $cheapest = collect($variants)->sortBy('price')->first();

        return [
            $cheapest->price,
            max(array_map(fn (ProductVariantOptionData $variant) => $variant->price, $variants)),
            $cheapest->regularPrice,
            array_sum(array_map(fn (ProductVariantOptionData $variant) => $variant->available, $variants)),
        ];
    }

    /** ارزان‌ترین ترکیبِ موجود؛ اگه هیچ‌کدوم موجود نبود، ارزان‌ترین ترکیب. */
    private function preselected(array $variants): ?int
    {
        if ($variants === []) {
            return null;
        }

        $sorted = collect($variants)->sortBy('price')->values();

        return ($sorted->first(fn (ProductVariantOptionData $variant) => $variant->available > 0) ?? $sorted->first())->id;
    }
}

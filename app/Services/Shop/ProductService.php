<?php

namespace App\Services\Shop;

use App\DTOs\Shop\InfoAttributeData;
use App\DTOs\Shop\ProductData;
use App\DTOs\Shop\VariantData;
use App\DTOs\Shop\VariantGenerationData;
use App\Enums\Shop\AttributeType;
use App\Exceptions\Shop\ShopException;
use App\Models\Shop\Attribute;
use App\Models\Shop\AttributeValue;
use App\Models\Shop\Product;
use App\Models\Shop\ProductAttribute;
use App\Models\Shop\ProductImage;
use App\Models\Shop\Variant;
use Illuminate\Support\Facades\DB;

/**
 * ساخت و ویرایش محصول، ویژگی‌های اطلاعاتی و تنوع‌ها از پنل ادمین.
 * هر تغییر موجودی از InventoryService::adjust رد میشه (تاریخچه + قانون «موجودی کمتر از رزرو نشه»)
 * و ستون‌های خلاصه‌ی محصول بعد از هر تغییر با ProductSummaryService به‌روز میشن.
 */
final class ProductService
{
    public function __construct(
        private ProductSummaryService $summary,
        private InventoryService $inventory,
        private VariantCombinationService $combinations,
    ) {}

    public function create(ProductData $data, ?int $actorId = null): Product
    {
        $product = DB::transaction(function () use ($data, $actorId) {
            $product = new Product();
            $product->fill($this->attributesFrom($data));
            $product->save();

            $product->categories()->sync($data->categoryIds);

            if (! $data->hasVariants && $data->stock > 0) {
                $this->inventory->adjust($product, $data->stock, $actorId, trans('shop.inventory.initial_stock', [], 'fa'));
            }

            return $product;
        });

        $this->summary->refresh($product);

        return $product->refresh();
    }

    /** @throws ShopException اگه موجودی جدید از تعداد رزروشده کمتر باشه */
    public function update(Product $product, ProductData $data, ?int $actorId = null): Product
    {
        DB::transaction(function () use ($product, $data, $actorId) {
            $currentStock = (int) $product->stock;

            $product->fill($this->attributesFrom($data));
            $product->save();

            $product->categories()->sync($data->categoryIds);

            if (! $data->hasVariants && $data->stock !== $currentStock) {
                $this->inventory->adjust($product, $data->stock, $actorId);
            }
        });

        $this->summary->refresh($product);

        return $product->refresh();
    }

    /**
     * جایگزینی ویژگی‌های اطلاعاتی محصول. فقط ویژگی‌های از نوع «اطلاعاتی» و مقدارهایی که واقعاً مال همون ویژگی‌ان پذیرفته میشن.
     *
     * @param  list<InfoAttributeData>  $rows
     */
    public function syncInfoAttributes(Product $product, array $rows): void
    {
        DB::transaction(function () use ($product, $rows) {
            $infoIds = array_map('intval', Attribute::query()
                ->where('type', AttributeType::Info->value)
                ->pluck('id')
                ->all());

            ProductAttribute::query()
                ->where('product_id', $product->getKey())
                ->whereIn('attribute_id', $infoIds)
                ->delete();

            $position = 0;

            foreach ($rows as $row) {
                if (! in_array($row->attributeId, $infoIds, true)) {
                    continue;
                }

                $valueId = $row->valueId !== null && AttributeValue::query()
                    ->whereKey($row->valueId)
                    ->where('attribute_id', $row->attributeId)
                    ->exists() ? $row->valueId : null;

                $text = $valueId === null && filled($row->valueText) ? trim($row->valueText) : null;

                if ($valueId === null && $text === null) {
                    continue;
                }

                ProductAttribute::query()->create([
                    'product_id' => $product->getKey(),
                    'attribute_id' => $row->attributeId,
                    'attribute_value_id' => $valueId,
                    'value_text' => $text,
                    'sort_order' => $position++,
                ]);
            }
        });
    }

    /**
     * تولید خودکار همه‌ی ترکیب‌های ممکن. ترکیب‌هایی که از قبل هست دست‌نخورده می‌مونن.
     *
     * @return int تعداد ترکیب‌های تازه
     *
     * @throws ShopException
     */
    public function generateVariants(Product $product, VariantGenerationData $data, ?int $actorId = null): int
    {
        if (! $product->has_variants) {
            throw ShopException::make('variants_disabled');
        }

        $selection = $this->validatedSelection($data->valueIdsByAttributeId);
        $this->assertSameAttributesAsExisting($product, $selection);

        $existingKeys = Variant::query()->where('product_id', $product->getKey())->pluck('combination_key')->all();

        $new = [];
        foreach ($this->combinations->generate($selection) as $combination) {
            $key = $this->combinations->keyFor($combination);

            if (! in_array($key, $existingKeys, true)) {
                $new[$key] = $combination;
            }
        }

        $max = (int) config('shop.catalog.max_variants_per_product');

        if (count($existingKeys) + count($new) > $max) {
            throw ShopException::make('too_many_variants', ['max' => $max]);
        }

        DB::transaction(function () use ($product, $new, $data, $actorId, $existingKeys) {
            $position = count($existingKeys);

            foreach ($new as $key => $combination) {
                $variant = Variant::query()->create([
                    'product_id' => $product->getKey(),
                    'combination_key' => $key,
                    'price' => $data->defaultPrice ?? 0,
                    // بدون قیمت پیش‌فرض، ترکیب غیرفعال می‌مونه تا ادمین قیمت بذاره؛ ترکیبِ فعالِ بدون قیمت هیچ‌وقت ساخته نمیشه
                    'is_active' => $data->defaultPrice !== null && $data->defaultPrice > 0,
                    'sort_order' => $position++,
                ]);

                foreach ($combination as $attributeId => $valueId) {
                    $variant->optionValues()->attach($valueId, ['attribute_id' => $attributeId]);
                }

                if ($data->defaultStock > 0) {
                    $this->inventory->adjust($variant, $data->defaultStock, $actorId, trans('shop.inventory.generated_variant', [], 'fa'));
                }
            }
        });

        $this->summary->refresh($product);

        return count($new);
    }

    /**
     * ذخیره‌ی قیمت، موجودی، SKU، تصویر و وضعیت تنوع‌ها. تصویری که مال همین محصول نباشه نادیده گرفته میشه.
     *
     * @param  list<VariantData>  $rows
     *
     * @throws ShopException
     */
    public function updateVariants(Product $product, array $rows, ?int $actorId = null): void
    {
        DB::transaction(function () use ($product, $rows, $actorId) {
            $variants = Variant::query()->where('product_id', $product->getKey())->get()->keyBy('id');
            $imageIds = array_map('intval', ProductImage::query()->where('product_id', $product->getKey())->pluck('id')->all());

            foreach ($rows as $row) {
                $variant = $variants->get($row->id);

                if ($variant === null) {
                    continue;
                }

                $currentStock = (int) $variant->stock;

                $variant->fill([
                    'price' => $row->price,
                    'sale_price' => $row->salePrice,
                    'sku' => $row->sku,
                    'image_id' => $row->imageId !== null && in_array($row->imageId, $imageIds, true) ? $row->imageId : null,
                    'is_active' => $row->isActive,
                ])->save();

                if ($row->stock !== $currentStock) {
                    $this->inventory->adjust($variant, $row->stock, $actorId);
                }
            }
        });

        $this->summary->refresh($product);
    }

    // ───────────── داخلی ─────────────

    /** @return array<string, mixed> */
    private function attributesFrom(ProductData $data): array
    {
        return [
            'title' => $data->title,
            'slug' => $data->slug,
            'short_description' => $data->shortDescription,
            'description' => $data->description,
            'status' => $data->status,
            'has_variants' => $data->hasVariants,
            // قیمت، تخفیف و SKU فقط برای محصول بدون تنوع؛ محصول دارای تنوع این‌ها رو روی هر تنوع داره
            'price' => $data->hasVariants ? null : $data->price,
            'sale_price' => $data->hasVariants ? null : $data->salePrice,
            'sku' => $data->hasVariants ? null : $data->sku,
            'seo_title' => $data->seoTitle,
            'seo_description' => $data->seoDescription,
        ];
    }

    /**
     * فقط ویژگی‌های «انتخابی» و مقدارهایی که واقعاً مال همون ویژگی‌ان؛ ویژگی بدون مقدار حذف میشه.
     *
     * @param  array<int, list<int>>  $valueIdsByAttributeId
     * @return array<int, list<int>>
     *
     * @throws ShopException
     */
    private function validatedSelection(array $valueIdsByAttributeId): array
    {
        $selection = [];

        foreach ($valueIdsByAttributeId as $attributeId => $valueIds) {
            $valueIds = array_values(array_unique(array_map('intval', $valueIds)));

            if ($valueIds !== []) {
                $selection[(int) $attributeId] = $valueIds;
            }
        }

        if ($selection === []) {
            throw ShopException::make('variant_selection_invalid');
        }

        $variantAttributeIds = array_map('intval', Attribute::query()
            ->whereIn('id', array_keys($selection))
            ->where('type', AttributeType::Variant->value)
            ->pluck('id')
            ->all());

        if (count($variantAttributeIds) !== count($selection)) {
            throw ShopException::make('variant_selection_invalid');
        }

        foreach ($selection as $attributeId => $valueIds) {
            $valid = AttributeValue::query()
                ->where('attribute_id', $attributeId)
                ->whereIn('id', $valueIds)
                ->count();

            if ($valid !== count($valueIds)) {
                throw ShopException::make('variant_selection_invalid');
            }
        }

        return $selection;
    }

    /**
     * همه‌ی ترکیب‌های یک محصول باید از یک مجموعه‌ی ثابت ویژگی (مثلاً حجم + بسته‌بندی) ساخته شده باشن.
     *
     * @param  array<int, list<int>>  $selection
     *
     * @throws ShopException
     */
    private function assertSameAttributesAsExisting(Product $product, array $selection): void
    {
        $first = Variant::query()->where('product_id', $product->getKey())->with('optionValues')->orderBy('id')->first();

        if ($first === null) {
            return;
        }

        $existing = $first->optionValues->pluck('pivot.attribute_id')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $selected = array_keys($selection);
        sort($selected);

        if ($existing !== $selected) {
            throw ShopException::make('variant_attributes_mismatch');
        }
    }
}

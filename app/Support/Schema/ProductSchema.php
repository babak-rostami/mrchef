<?php

namespace App\Support\Schema;

use App\DTOs\Shop\ProductPageData;
use App\Support\Shop\Money;
use Illuminate\Support\Str;

/**
 * اسکیمای schema.org/Product برای صفحه‌ی محصول. قیمت‌ها توی دیتابیس تومانه، ولی ISO 4217 فقط «IRR» (ریال)
 * داره؛ پس همون ضرب‌در-۱۰ درگاه (Money::toRial) اینجا هم استفاده میشه.
 */
class ProductSchema
{
    public static function build(ProductPageData $page, string $url): array
    {
        $product = $page->product;

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->title,
            'url' => $url,
            'image' => array_values(array_map(fn ($image) => $image->image_url, $page->gallery)) ?: [$product->image_url],
            'description' => Str::limit(
                trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) ($product->short_description ?: $product->description)))),
                300
            ),
        ];

        if (filled($product->sku)) {
            $schema['sku'] = $product->sku;
        }

        // محصولی که هیچ قیمتی نداره (مثلاً تنوع‌هاش هنوز قیمت‌دار نشدن) offer هم نداره
        if ($page->minPrice > 0) {
            $schema['offers'] = self::offers($page, $url);
        }

        return $schema;
    }

    private static function offers(ProductPageData $page, string $url): array
    {
        $availability = $page->inStock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock';

        if ($page->hasPriceRange()) {
            return [
                '@type' => 'AggregateOffer',
                'priceCurrency' => 'IRR',
                'lowPrice' => Money::toRial($page->minPrice),
                'highPrice' => Money::toRial($page->maxPrice),
                'offerCount' => count($page->variants),
                'availability' => $availability,
                'url' => $url,
            ];
        }

        return [
            '@type' => 'Offer',
            'priceCurrency' => 'IRR',
            'price' => Money::toRial($page->minPrice),
            'availability' => $availability,
            'url' => $url,
        ];
    }
}

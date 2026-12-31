<?php

namespace Tests\Support;

use App\DTOs\Shop\CheckoutData;
use App\Enums\Shop\AttributeType;
use App\Models\Shop\Attribute;
use App\Models\Shop\AttributeValue;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Models\Shop\Variant;
use App\Models\User;
use App\Services\Shop\InventoryService;
use App\Services\Shop\ProductSummaryService;
use Illuminate\Support\Str;

/**
 * کمک‌کننده‌های مشترک تست‌های فروشگاه.
 */
final class Shop
{
    /** محصول ساده‌ی منتشرشده */
    public static function product(int $price = 100000, int $stock = 10, ?int $salePrice = null, array $attributes = []): Product
    {
        $product = Product::factory()->create(array_merge([
            'price' => $price,
            'sale_price' => $salePrice,
            'stock' => $stock,
        ], $attributes));

        app(ProductSummaryService::class)->refresh($product);

        return $product->fresh();
    }

    /**
     * محصول منتشرشده با یک ویژگی «حجم» و یک تنوع برای هر مقدار.
     *
     * @param  array<string, array{0: int, 1: int}>  $definitions  برچسب => [قیمت، موجودی]
     * @return array{0: Product, 1: array<string, Variant>}
     */
    public static function variantProduct(array $definitions = ['500ml' => [250000, 10], '1l' => [450000, 5]]): array
    {
        $product = Product::factory()->withVariants()->create();
        $attribute = Attribute::factory()->create(['name' => 'حجم', 'type' => AttributeType::Variant]);

        $variants = [];
        foreach ($definitions as $label => [$price, $stock]) {
            $value = AttributeValue::factory()->create(['attribute_id' => $attribute->getKey(), 'value' => $label]);

            $variants[$label] = Variant::factory()
                ->forProduct($product)
                ->withOptions($value)
                ->create(['price' => $price, 'stock' => $stock]);
        }

        app(ProductSummaryService::class)->refresh($product);

        return [$product->fresh(), $variants];
    }

    public static function checkoutData(?string $token = null): CheckoutData
    {
        return new CheckoutData(
            checkoutToken: $token ?? (string) Str::uuid(),
            recipientName: 'علی رضایی',
            recipientMobile: '09123456789',
            address: 'گیلان، رشت، خیابان نمونه، کوچه ۳، پلاک ۱۲، واحد ۲',
            postalCode: null,
            customerNote: null,
        );
    }

    /**
     * سفارشِ ساده برای تست سرویس‌های موجودی/وضعیت (بدون عبور از سبد خرید و بدون رزرو).
     *
     * @param  list<array{0: Product, 1: ?Variant, 2: int}>  $lines  [محصول، تنوع|null، تعداد]
     */
    public static function draftOrder(array $lines, ?User $user = null): Order
    {
        $user ??= User::factory()->create();

        $order = (new Order())->forceFill([
            'user_id' => $user->getKey(),
            'recipient_name' => 'علی رضایی',
            'recipient_mobile' => '09123456789',
            'address' => 'گیلان، رشت، خیابان نمونه، کوچه ۳، پلاک ۱۲',
            'subtotal' => 0,
            'discount_total' => 0,
            'shipping_cost' => 0,
            'total' => 0,
        ]);
        $order->save();
        $order->forceFill(['order_number' => 1000 + $order->getKey()])->save();

        foreach ($lines as [$product, $variant, $quantity]) {
            $order->items()->create([
                'product_id' => $product->getKey(),
                'variant_id' => $variant?->getKey(),
                'product_title' => $product->title,
                'variant_title' => null,
                'unit_regular_price' => 1000,
                'unit_price' => 1000,
                'quantity' => $quantity,
                'line_total' => 1000 * $quantity,
            ]);
        }

        return $order->load('items');
    }

    /** سفارشِ در انتظار پرداخت که موجودیش رزرو شده و مبلغش مشخصه (آماده‌ی شروع پرداخت). */
    public static function reservedOrder(?Product $product = null, int $quantity = 2, int $total = 200000, ?User $user = null): Order
    {
        $product ??= self::product(stock: 10);

        $order = self::draftOrder([[$product, null, $quantity]], $user);
        $order->forceFill(['subtotal' => $total, 'total' => $total])->save();

        app(InventoryService::class)->reserve($order);

        return $order->fresh();
    }
}

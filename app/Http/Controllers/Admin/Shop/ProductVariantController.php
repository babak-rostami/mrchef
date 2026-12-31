<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Exceptions\Shop\ShopException;
use App\Http\Controllers\Admin\Shop\Concerns\RedirectsToProduct;
use App\Http\Controllers\Controller;
use App\Http\Requests\shop\GenerateVariantsRequest;
use App\Http\Requests\shop\UpdateVariantsRequest;
use App\Models\Shop\Product;
use App\Services\Shop\ProductService;
use Illuminate\Http\RedirectResponse;

class ProductVariantController extends Controller
{
    use RedirectsToProduct;

    public function __construct(private ProductService $products) {}

    public function generate(GenerateVariantsRequest $request, int $product): RedirectResponse
    {
        $product = Product::query()->findOrFail($product);

        try {
            $created = $this->products->generateVariants($product, $request->toData(), $request->user()->getKey());
        } catch (ShopException $e) {
            return $this->backToProduct($product->getKey(), 'variants', 'error', $e->getMessage());
        }

        return $this->backToProduct(
            $product->getKey(),
            'variants',
            $created > 0 ? 'success' : 'info',
            $created > 0
                ? "{$created} ترکیب جدید ساخته شد؛ قیمت و موجودی هرکدام را در جدول زیر کامل کنید."
                : 'ترکیب جدیدی ساخته نشد؛ همه‌ی ترکیب‌های انتخاب‌شده از قبل وجود دارند.'
        );
    }

    public function update(UpdateVariantsRequest $request, int $product): RedirectResponse
    {
        $product = Product::query()->findOrFail($product);

        try {
            $this->products->updateVariants($product, $request->toData(), $request->user()->getKey());
        } catch (ShopException $e) {
            return $this->backToProduct($product->getKey(), 'variants', 'error', $e->getMessage());
        }

        return $this->backToProduct($product->getKey(), 'variants', 'success', 'تنوع‌ها ذخیره شدند.');
    }
}

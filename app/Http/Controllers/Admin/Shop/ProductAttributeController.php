<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Http\Controllers\Admin\Shop\Concerns\RedirectsToProduct;
use App\Http\Controllers\Controller;
use App\Http\Requests\shop\SyncInfoAttributesRequest;
use App\Models\Shop\Product;
use App\Services\Shop\ProductService;
use Illuminate\Http\RedirectResponse;

/** ویژگی‌های اطلاعاتی محصول (کشور سازنده، برند، ...). */
class ProductAttributeController extends Controller
{
    use RedirectsToProduct;

    public function __construct(private ProductService $products) {}

    public function update(SyncInfoAttributesRequest $request, int $product): RedirectResponse
    {
        $product = Product::query()->findOrFail($product);

        $this->products->syncInfoAttributes($product, $request->toData());

        return $this->backToProduct($product->getKey(), 'attributes', 'success', 'ویژگی‌های محصول ذخیره شد.');
    }
}

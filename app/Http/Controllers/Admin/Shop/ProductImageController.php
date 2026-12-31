<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Enums\Shop\MoveDirection;
use App\Exceptions\Shop\ShopException;
use App\Http\Controllers\Admin\Shop\Concerns\RedirectsToProduct;
use App\Http\Controllers\Controller;
use App\Http\Requests\shop\ProductImagesRequest;
use App\Models\Shop\Product;
use App\Models\Shop\ProductImage;
use App\Services\Shop\ProductImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductImageController extends Controller
{
    use RedirectsToProduct;

    public function __construct(private ProductImageService $images) {}

    public function store(ProductImagesRequest $request, int $product): RedirectResponse
    {
        $product = Product::query()->findOrFail($product);

        try {
            $created = $this->images->upload($product, $request->uploadedImages());
        } catch (ShopException $e) {
            return $this->backToProduct($product->getKey(), 'images', 'error', $e->getMessage());
        }

        return $this->backToProduct($product->getKey(), 'images', 'success', count($created) . ' تصویر اضافه شد.');
    }

    public function setMain(int $product, int $image): RedirectResponse
    {
        [$product, $image] = $this->find($product, $image);

        $this->images->setMain($product, $image);

        return $this->backToProduct($product->getKey(), 'images', 'success', 'تصویر اصلی تغییر کرد.');
    }

    public function move(Request $request, int $product, int $image): RedirectResponse
    {
        [$product, $image] = $this->find($product, $image);

        $direction = MoveDirection::tryFrom((string) $request->input('direction'));
        abort_if($direction === null, 422);

        $this->images->move($product, $image, $direction);

        return $this->backToProduct($product->getKey(), 'images', 'success', 'ترتیب تصاویر تغییر کرد.');
    }

    public function destroy(int $product, int $image): RedirectResponse
    {
        [$product, $image] = $this->find($product, $image);

        $this->images->delete($product, $image);

        return $this->backToProduct($product->getKey(), 'images', 'success', 'تصویر حذف شد.');
    }

    /** @return array{0: Product, 1: ProductImage} تصویر حتماً باید مال همین محصول باشه */
    private function find(int $productId, int $imageId): array
    {
        $product = Product::query()->findOrFail($productId);
        $image = ProductImage::query()->where('product_id', $product->getKey())->findOrFail($imageId);

        return [$product, $image];
    }
}

<?php

use App\Enums\Shop\MoveDirection;
use App\Exceptions\Shop\ShopException;
use App\Models\Shop\ProductImage;
use App\Models\Shop\Variant;
use App\Services\Shop\ProductImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Shop;

/*
| آپلود واقعی با ImageUploadService (GD + WebP) روی دیسک fake؛ اگه GD بدون WebP باشه skip میشه.
*/

beforeEach(function () {
    if (! function_exists('imagewebp')) {
        $this->markTestSkipped('GD بدون پشتیبانی WebP؛ تست‌های تصویر اجرا نمی‌شن.');
    }

    Storage::fake('ftp');
    $this->service = app(ProductImageService::class);
    $this->product = Shop::product(attributes: ['slug' => 'olive-oil']);
});

function shopFakeImages(int $count): array
{
    return array_map(fn (int $i) => UploadedFile::fake()->image("photo-{$i}.jpg", 800, 600), range(1, $count));
}

test('uploaded images are stored in order, with thumbnails, and the first one becomes the main image', function () {
    $images = $this->service->upload($this->product, shopFakeImages(2));

    expect($images)->toHaveCount(2)
        ->and($images[0]->is_main)->toBeTrue()
        ->and($images[1]->is_main)->toBeFalse()
        ->and($images[0]->sort_order)->toBe(1)
        ->and($images[1]->sort_order)->toBe(2)
        ->and($images[0]->image)->toStartWith(config('shop.images.directories.product'))
        ->and($this->product->fresh()->mainImage->id)->toBe($images[0]->id);

    foreach ($images as $image) {
        Storage::disk('ftp')->assertExists($image->image);
        Storage::disk('ftp')->assertExists($image->thumb_path);
    }
});

test('more uploads keep the current main image and continue the order', function () {
    $first = $this->service->upload($this->product, shopFakeImages(1));
    $more = $this->service->upload($this->product, shopFakeImages(2));

    expect(ProductImage::where('product_id', $this->product->id)->where('is_main', true)->count())->toBe(1)
        ->and(ProductImage::where('is_main', true)->sole()->id)->toBe($first[0]->id)
        ->and($more[1]->sort_order)->toBe(3);
});

test('the number of images per product is limited and nothing is stored beyond it', function () {
    config(['shop.images.max_per_product' => 2]);
    $this->service->upload($this->product, shopFakeImages(2));

    expect(fn () => $this->service->upload($this->product, shopFakeImages(1)))
        ->toThrow(fn (ShopException $e) => expect($e->errorKey)->toBe('too_many_images'));

    expect(ProductImage::count())->toBe(2)
        ->and(Storage::disk('ftp')->allFiles())->toHaveCount(4); // دو تصویر + دو تامبنیل
});

test('exactly one image is main at any time, and the admin can pick any of them', function () {
    [$first, $second, $third] = $this->service->upload($this->product, shopFakeImages(3));

    $this->service->setMain($this->product, $third);

    expect($third->fresh()->is_main)->toBeTrue()
        ->and($first->fresh()->is_main)->toBeFalse()
        ->and($second->fresh()->is_main)->toBeFalse()
        ->and(ProductImage::where('is_main', true)->count())->toBe(1);
});

test('images move one step up or down and the edges stay put', function () {
    [$first, $second, $third] = $this->service->upload($this->product, shopFakeImages(3));
    $order = fn () => ProductImage::where('product_id', $this->product->id)->orderBy('sort_order')->pluck('id')->all();

    $this->service->move($this->product, $third, MoveDirection::Up);
    expect($order())->toBe([$first->id, $third->id, $second->id]);

    $this->service->move($this->product, $first, MoveDirection::Up); // بالاترین
    $this->service->move($this->product, $second, MoveDirection::Down); // پایین‌ترین
    expect($order())->toBe([$first->id, $third->id, $second->id]);

    $this->service->move($this->product, $first, MoveDirection::Down);
    expect($order())->toBe([$third->id, $first->id, $second->id]);
});

test('deleting the main image removes its files, promotes the next one and frees the variants that used it', function () {
    [$first, $second] = $this->service->upload($this->product, shopFakeImages(2));
    [, $variants] = Shop::variantProduct(['500ml' => [250000, 5]]);
    $variant = $variants['500ml'];
    $variant->update(['image_id' => $first->id]);

    $this->service->delete($this->product, $first);

    Storage::disk('ftp')->assertMissing($first->image);
    Storage::disk('ftp')->assertMissing($first->thumb_path);
    Storage::disk('ftp')->assertExists($second->image);

    expect(ProductImage::find($first->id))->toBeNull()
        ->and($second->fresh()->is_main)->toBeTrue()
        ->and($variant->fresh()->image_id)->toBeNull();
});

test('deleting the last image leaves the product without images', function () {
    [$only] = $this->service->upload($this->product, shopFakeImages(1));

    $this->service->delete($this->product, $only);

    expect(ProductImage::count())->toBe(0)
        ->and($this->product->fresh()->thumb_url)->toBe($this->product->defaultImage());
});

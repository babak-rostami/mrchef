<?php

namespace App\Services\Shop;

use App\Enums\Shop\MoveDirection;
use App\Exceptions\Shop\ShopException;
use App\Models\Shop\Product;
use App\Models\Shop\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * گالری تصاویر محصول با ImageUploadService موجود (آپلود روی FTP، تبدیل به webp، تامبنیل).
 * همیشه دقیقاً یک تصویر اصلی (is_main) وجود داره، مگه اینکه محصول عکس نداشته باشه.
 */
final class ProductImageService
{
    public function __construct(private ImageUploadService $images) {}

    /**
     * @param  list<UploadedFile>  $files
     * @return list<ProductImage>
     *
     * @throws ShopException اگه تعداد تصاویر از سقف مجاز بیشتر بشه
     */
    public function upload(Product $product, array $files): array
    {
        $max = (int) config('shop.images.max_per_product');

        if (ProductImage::query()->where('product_id', $product->getKey())->count() + count($files) > $max) {
            throw ShopException::make('too_many_images', ['max' => $max]);
        }

        $uploaded = [];

        try {
            foreach ($files as $file) {
                $uploaded[] = $this->images->upload(
                    $file,
                    config('shop.images.directories.product'),
                    array_merge(config('shop.images.product_upload'), ['filename' => Str::limit($product->slug, 30, '')])
                );
            }

            $created = DB::transaction(function () use ($product, $uploaded) {
                $position = (int) ProductImage::query()->where('product_id', $product->getKey())->max('sort_order');
                $rows = [];

                foreach ($uploaded as $path) {
                    $rows[] = ProductImage::query()->create([
                        'product_id' => $product->getKey(),
                        'image' => $path,
                        'alt' => $product->title,
                        'is_main' => false,
                        'sort_order' => ++$position,
                    ]);
                }

                $this->ensureMain($product);

                return $rows;
            });
        } catch (Throwable $e) {
            // فایل‌هایی که قبل از شکست آپلود شدن رو پاک می‌کنیم تا روی FTP یتیم نمونن
            foreach ($uploaded as $path) {
                $this->deleteFiles($path);
            }

            throw $e;
        }

        return $created;
    }

    public function setMain(Product $product, ProductImage $image): void
    {
        DB::transaction(function () use ($product, $image) {
            ProductImage::query()->where('product_id', $product->getKey())->update(['is_main' => false]);
            ProductImage::query()->whereKey($image->getKey())->where('product_id', $product->getKey())->update(['is_main' => true]);
        });
    }

    /** یک جایگاه بالا/پایین. ترتیب همیشه از ۰ پشت‌سرهم بازنویسی میشه. */
    public function move(Product $product, ProductImage $image, MoveDirection $direction): void
    {
        DB::transaction(function () use ($product, $image, $direction) {
            $ordered = ProductImage::query()
                ->where('product_id', $product->getKey())
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->values()
                ->all();

            $index = array_search($image->getKey(), array_map(fn (ProductImage $item) => $item->getKey(), $ordered), true);
            $target = $index === false ? null : $index + $direction->offset();

            if ($target === null || $target < 0 || $target >= count($ordered)) {
                return;
            }

            [$ordered[$index], $ordered[$target]] = [$ordered[$target], $ordered[$index]];

            foreach ($ordered as $position => $item) {
                if ((int) $item->sort_order !== $position) {
                    $item->update(['sort_order' => $position]);
                }
            }
        });
    }

    /** حذف تصویر (ردیف و فایل‌ها). اگه اصلی بود، اولین تصویر باقی‌مونده اصلی میشه. تنوع‌هایی که ازش استفاده می‌کردن به تصویر پیش‌فرض برمی‌گردن. */
    public function delete(Product $product, ProductImage $image): void
    {
        $path = $image->image;

        DB::transaction(function () use ($product, $image) {
            $image->delete();
            $this->ensureMain($product);
        });

        $this->deleteFiles($path);
    }

    // ───────────── داخلی ─────────────

    private function ensureMain(Product $product): void
    {
        $hasMain = ProductImage::query()->where('product_id', $product->getKey())->where('is_main', true)->exists();

        if ($hasMain) {
            return;
        }

        $first = ProductImage::query()
            ->where('product_id', $product->getKey())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();

        $first?->update(['is_main' => true]);
    }

    private function deleteFiles(string $path): void
    {
        $thumb = str_replace('.webp', '-thumb.webp', $path);

        $this->images->delete($path);
        $this->images->delete($thumb);
    }
}

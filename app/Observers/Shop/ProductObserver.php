<?php

namespace App\Observers\Shop;

use App\Models\Shop\Product;
use App\Services\Editor\EditorService;
use App\Services\ImageUploadService;

/** عکس‌های داخل متن توضیحات (CKEditor) و فایل‌های تصاویر محصول رو با خودِ محصول هماهنگ نگه می‌داره. */
class ProductObserver
{
    public function __construct(private EditorService $editorService, private ImageUploadService $images) {}

    public function created(Product $product): void
    {
        $this->editorService->sync($product, 'description');
    }

    /** فقط وقتی متن عوض شده؛ تغییر قیمت یا موجودی نباید HTML توضیحات رو دوباره پردازش کنه */
    public function updated(Product $product): void
    {
        if ($product->wasChanged('description')) {
            $this->editorService->sync($product, 'description');
        }
    }

    public function deleting(Product $product): void
    {
        foreach ($product->images as $image) {
            $this->images->delete($image->image);
            $this->images->delete($image->thumb_path);
        }

        foreach ($product->editorImages as $editorImage) {
            $this->images->delete($editorImage->image_path);
            $editorImage->delete();
        }
    }
}

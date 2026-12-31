<?php

namespace App\Observers\Shop;

use App\Models\Shop\Category;
use App\Services\Editor\EditorService;
use App\Services\ImageUploadService;

class CategoryObserver
{
    public function __construct(private EditorService $editorService, private ImageUploadService $images) {}

    public function created(Category $category): void
    {
        $this->editorService->sync($category, 'body');
    }

    public function updated(Category $category): void
    {
        if ($category->wasChanged('body')) {
            $this->editorService->sync($category, 'body');
        }
    }

    public function deleting(Category $category): void
    {
        if ($category->image) {
            $this->images->delete($category->image_path);
            $this->images->delete($category->thumb_path);
        }

        foreach ($category->editorImages as $editorImage) {
            $this->images->delete($editorImage->image_path);
            $editorImage->delete();
        }
    }
}

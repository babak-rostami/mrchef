<?php

namespace App\Services\Shop;

use App\DTOs\Shop\CategoryData;
use App\Models\Shop\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/** ساخت و ویرایش دسته‌بندی فروشگاه. اسلاگ بعد از ساخت ثابته (آدرس صفحه، مثل رسپی و دسته‌بندی رسپی‌ها). */
final class CategoryService
{
    public function __construct(private ImageUploadService $images) {}

    public function create(CategoryData $data, ?UploadedFile $image = null): Category
    {
        $category = new Category();
        $category->fill($this->attributesFrom($data) + ['slug' => $data->slug]);

        if ($image !== null) {
            $category->image = $this->images->upload(
                $image,
                config('shop.images.directories.category'),
                array_merge(config('shop.images.category_upload'), ['filename' => Str::limit($data->slug, 30, '')])
            );
        }

        $category->save();

        return $category;
    }

    public function update(Category $category, CategoryData $data, ?UploadedFile $image = null): Category
    {
        $category->fill($this->attributesFrom($data));

        if ($image !== null) {
            $category->image = $this->images->replace(
                $image,
                $category->image,
                config('shop.images.directories.category'),
                config('shop.images.category_upload')
            );
        }

        $category->save();

        return $category;
    }

    /** @return array<string, mixed> */
    private function attributesFrom(CategoryData $data): array
    {
        return [
            'parent_id' => $data->parentId,
            'name' => $data->name,
            'title' => $data->title,
            'description' => $data->description,
            'body' => $data->body,
            'status' => $data->status,
            'priority' => $data->priority,
        ];
    }
}

<?php

namespace App\Http\Requests\shop;

use App\DTOs\Shop\CategoryData;
use App\Support\Shop\Digits;
use App\Support\Shop\ShopRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * قوانین مشترک دسته‌بندی فروشگاه. اسلاگ فقط موقع ساخت گرفته میشه (آدرس صفحه بعداً عوض نمیشه).
 * والد فقط یک دسته‌ی اصلی (بدون والد) و غیر از خودِ دسته می‌تونه باشه.
 */
abstract class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        if (is_string($priority = $this->input('priority'))) {
            $normalized['priority'] = Digits::clean($priority);
        }

        if (is_string($slug = $this->input('slug'))) {
            $normalized['slug'] = mb_strtolower(trim($slug));
        }

        $this->merge($normalized);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $parentRules = ['nullable', 'integer', Rule::exists('shop_categories', 'id')->whereNull('parent_id')];

        // موقع ویرایش، دسته نمی‌تونه والد خودش باشه
        if ($this->route('category') !== null) {
            $parentRules[] = Rule::notIn([(string) $this->route('category')]);
        }

        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'title' => ['required', 'string', 'min:2', 'max:100'],
            'description' => ['nullable', 'string', 'max:320'],
            'body' => ['nullable', 'string'],
            'parent_id' => $parentRules,
            'status' => ['required', 'in:0,1'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'image' => [
                'nullable',
                'image',
                'mimes:' . implode(',', config('shop.images.mimes')),
                'max:' . (int) config('shop.images.max_kb'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'نام دسته‌بندی را وارد کنید.',
            'title.required' => 'عنوان صفحه‌ی دسته‌بندی را وارد کنید.',
            'slug.required' => 'اسلاگ انگلیسی را وارد کنید.',
            'slug.regex' => 'اسلاگ فقط می‌تواند شامل حروف کوچک انگلیسی، عدد و خط تیره باشد.',
            'slug.unique' => 'این اسلاگ قبلاً برای دسته‌بندی دیگری ثبت شده است.',
            'parent_id.exists' => 'دسته‌ی پدر باید یک دسته‌ی اصلی باشد.',
            'parent_id.not_in' => 'یک دسته‌بندی نمی‌تواند پدر خودش باشد.',
            'image.image' => 'فایل انتخاب‌شده تصویر معتبر نیست.',
            'image.mimes' => 'فرمت تصویر معتبر نیست.',
            'image.max' => 'حجم تصویر بیشتر از حد مجاز است.',
        ];
    }

    public function toData(): CategoryData
    {
        $data = $this->validated();

        return new CategoryData(
            name: trim($data['name']),
            slug: $data['slug'] ?? '',
            title: trim($data['title']),
            description: filled($data['description'] ?? null) ? trim($data['description']) : null,
            body: filled($data['body'] ?? null) ? $data['body'] : null,
            parentId: filled($data['parent_id'] ?? null) ? (int) $data['parent_id'] : null,
            status: (int) $data['status'],
            priority: (int) ($data['priority'] ?? 0),
        );
    }
}

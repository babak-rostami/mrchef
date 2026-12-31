<?php

namespace App\Http\Requests\shop;

use Illuminate\Foundation\Http\FormRequest;

/** آپلود چند تصویر برای محصول؛ نوع و حجم از config('shop.images') میاد (یک منبع). */
class ProductImagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'images' => ['required', 'array', 'min:1', 'max:' . (int) config('shop.images.max_per_product')],
            'images.*' => [
                'file',
                'image',
                'mimes:' . implode(',', config('shop.images.mimes')),
                'max:' . (int) config('shop.images.max_kb'),
            ],
        ];
    }

    public function messages(): array
    {
        $formats = strtoupper(implode('، ', config('shop.images.mimes')));
        $maxMb = round(config('shop.images.max_kb') / 1024, 1);

        return [
            'images.required' => 'حداقل یک تصویر انتخاب کنید.',
            'images.max' => 'حداکثر :max تصویر را می‌توانید یک‌جا انتخاب کنید.',
            'images.*.image' => "فایل انتخاب‌شده تصویر معتبر نیست. فرمت‌های مجاز: {$formats}",
            'images.*.mimes' => "فرمت تصویر معتبر نیست. فرمت‌های مجاز: {$formats}",
            'images.*.max' => "حجم هر تصویر نباید بیشتر از {$maxMb} مگابایت باشد.",
            'images.*.uploaded' => 'آپلود یکی از تصاویر کامل انجام نشد. دوباره تلاش کنید.',
        ];
    }

    /** @return list<\Illuminate\Http\UploadedFile> */
    public function uploadedImages(): array
    {
        return array_values((array) $this->file('images', []));
    }
}

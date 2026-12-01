<?php

// namespace قبلاً App\Http\Requests\Category (با C بزرگ) بود ولی پوشه‌ی فایل
// lowercase ئه (category/) و StoreRequest همین پوشه هم lowercase بود. روی
// Linux/Docker (فایل‌سیستم case-sensitive) PSR-4 این کلاس رو پیدا نمی‌کرد.
namespace App\Http\Requests\category;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * slug عمداً اینجا نیست: اسلاگ = آدرس صفحه و (مثل رسپی و ماده اولیه) بعد از
     * ساخت نباید عوض بشه؛ فرم ویرایش هم فقط نمایشش میده. قبلاً قانون slug اینجا
     * بود و با یه درخواست دستی میشد اسلاگ رو عوض کرد (و unique->ignore هم به‌جای
     * id، خودِ slug رو می‌گرفت و درست کار نمی‌کرد).
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'priority' => 'required|numeric|min:1',
            'name' => 'required|string|max:40',
            'title' => 'required|string|max:40',
            'name_en' => 'required|string|max:40',
            'description' => 'required|string',
            'body'           => 'nullable|string',
            'image' => 'nullable|image|mimes:jpg,png,jpeg,webp|max:8000',
            'parent_id' => 'nullable|exists:categories,id',
        ];
    }
}

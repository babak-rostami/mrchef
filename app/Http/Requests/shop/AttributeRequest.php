<?php

namespace App\Http\Requests\shop;

use App\DTOs\Shop\AttributeData;
use App\Enums\Shop\AttributeType;
use App\Support\Shop\Digits;
use App\Support\Shop\ShopRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** ساخت ویژگی. نوع و اسلاگ فقط موقع ساخت تعیین میشه؛ تغییر نوعِ ویژگیِ در حال استفاده تنوع‌ها رو خراب می‌کنه. */
class AttributeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        if (is_string($order = $this->input('sort_order'))) {
            $normalized['sort_order'] = Digits::clean($order);
        }

        if (is_string($slug = $this->input('slug'))) {
            $normalized['slug'] = mb_strtolower(trim($slug));
        }

        $this->merge($normalized);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'slug' => [...ShopRules::slug(), Rule::unique('shop_attributes', 'slug')],
            'type' => ['required', Rule::enum(AttributeType::class)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'نام ویژگی را وارد کنید.',
            'slug.required' => 'اسلاگ انگلیسی را وارد کنید.',
            'slug.regex' => 'اسلاگ فقط می‌تواند شامل حروف کوچک انگلیسی، عدد و خط تیره باشد.',
            'slug.unique' => 'این اسلاگ قبلاً ثبت شده است.',
            'type.required' => 'نوع ویژگی را انتخاب کنید.',
        ];
    }

    public function toData(): AttributeData
    {
        $data = $this->validated();

        return new AttributeData(
            name: trim($data['name']),
            slug: $data['slug'],
            type: AttributeType::from($data['type']),
            sortOrder: (int) ($data['sort_order'] ?? 0),
        );
    }
}

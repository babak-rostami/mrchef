<?php

namespace App\Http\Requests\shop;

use App\DTOs\Shop\VariantGenerationData;
use App\Support\Shop\Digits;
use App\Support\Shop\ShopRules;
use Illuminate\Foundation\Http\FormRequest;

/** تولید ترکیب‌ها: attribute_values[شناسه‌ی ویژگی][] = شناسه‌ی مقدار. سازگاری ویژگی/مقدار توی ProductService بررسی میشه. */
class GenerateVariantsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['default_price', 'default_stock'] as $field) {
            if (is_string($value = $this->input($field))) {
                $normalized[$field] = Digits::clean($value);
            }
        }

        $this->merge($normalized);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'attribute_values' => ['required', 'array'],
            'attribute_values.*' => ['array'],
            'attribute_values.*.*' => ['integer', 'exists:shop_attribute_values,id'],
            'default_price' => ShopRules::price(required: false),
            'default_stock' => ShopRules::stock(),
        ];
    }

    public function messages(): array
    {
        return [
            'attribute_values.required' => 'حداقل یک مقدار برای ساخت ترکیب‌ها انتخاب کنید.',
            'default_price.integer' => 'قیمت پیش‌فرض باید یک عدد صحیح (به تومان) باشد.',
            'default_stock.integer' => 'موجودی پیش‌فرض باید یک عدد صحیح باشد.',
        ];
    }

    public function toData(): VariantGenerationData
    {
        $data = $this->validated();
        $selection = [];

        foreach ($data['attribute_values'] as $attributeId => $valueIds) {
            $selection[(int) $attributeId] = array_map('intval', $valueIds);
        }

        return new VariantGenerationData(
            valueIdsByAttributeId: $selection,
            defaultPrice: filled($data['default_price'] ?? null) ? (int) $data['default_price'] : null,
            defaultStock: (int) ($data['default_stock'] ?? 0),
        );
    }
}

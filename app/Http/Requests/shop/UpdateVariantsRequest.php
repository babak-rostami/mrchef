<?php

namespace App\Http\Requests\shop;

use App\DTOs\Shop\VariantData;
use App\Support\Shop\Digits;
use App\Support\Shop\ShopRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** ویرایش گروهیِ تنوع‌ها: variants[شناسه‌ی تنوع][price|sale_price|stock|sku|image_id|is_active] */
class UpdateVariantsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $variants = $this->input('variants');

        if (! is_array($variants)) {
            return;
        }

        foreach ($variants as $id => $row) {
            if (! is_array($row)) {
                continue;
            }

            foreach (['price', 'sale_price', 'stock'] as $field) {
                if (isset($row[$field]) && is_string($row[$field])) {
                    $variants[$id][$field] = Digits::clean($row[$field]);
                }
            }

            if (isset($row['sku']) && is_string($row['sku'])) {
                $variants[$id]['sku'] = trim($row['sku']);
            }
        }

        $this->merge(['variants' => $variants]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = ['variants' => ['required', 'array']];

        foreach (array_keys((array) $this->input('variants', [])) as $id) {
            if (! ctype_digit((string) $id)) {
                continue;
            }

            $rules["variants.{$id}.price"] = ShopRules::price();
            $rules["variants.{$id}.sale_price"] = ShopRules::salePrice("variants.{$id}.price");
            $rules["variants.{$id}.stock"] = ShopRules::stock(required: true);
            $rules["variants.{$id}.sku"] = ['nullable', 'string', 'max:64', Rule::unique('shop_variants', 'sku')->ignore((int) $id)];
            $rules["variants.{$id}.image_id"] = ['nullable', 'integer'];
            $rules["variants.{$id}.is_active"] = ['nullable', 'boolean'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'variants.*.price.required' => 'قیمت همه‌ی ترکیب‌ها را وارد کنید.',
            'variants.*.price.integer' => 'قیمت باید یک عدد صحیح (به تومان) باشد.',
            'variants.*.price.min' => 'قیمت باید بیشتر از صفر باشد.',
            'variants.*.sale_price.lt' => 'قیمت با تخفیف باید کمتر از قیمت اصلی همان ترکیب باشد.',
            'variants.*.stock.required' => 'موجودی همه‌ی ترکیب‌ها را وارد کنید.',
            'variants.*.stock.integer' => 'موجودی باید یک عدد صحیح باشد.',
            'variants.*.sku.unique' => 'این SKU قبلاً برای تنوع دیگری ثبت شده است.',
        ];
    }

    /** @return list<VariantData> */
    public function toData(): array
    {
        $rows = [];

        foreach ((array) ($this->validated()['variants'] ?? []) as $id => $row) {
            $rows[] = new VariantData(
                id: (int) $id,
                price: (int) $row['price'],
                salePrice: filled($row['sale_price'] ?? null) ? (int) $row['sale_price'] : null,
                stock: (int) $row['stock'],
                sku: filled($row['sku'] ?? null) ? (string) $row['sku'] : null,
                imageId: filled($row['image_id'] ?? null) ? (int) $row['image_id'] : null,
                isActive: (bool) ($row['is_active'] ?? false),
            );
        }

        return $rows;
    }
}

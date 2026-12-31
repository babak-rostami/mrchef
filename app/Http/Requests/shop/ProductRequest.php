<?php

namespace App\Http\Requests\shop;

use App\DTOs\Shop\ProductData;
use App\Enums\Shop\ProductStatus;
use App\Support\Shop\Digits;
use App\Support\Shop\ShopRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * قوانین مشترک ساخت و ویرایش محصول؛ فقط قانون یکتایی اسلاگ توی کلاس‌های Store/Update فرق می‌کنه.
 * مجوز دسترسی با میدلور role:admin روی گروه روت‌ها انجام میشه (مثل بقیه‌ی فرم‌های ادمین).
 */
abstract class ProductRequest extends FormRequest
{
    /** @return list<mixed> */
    abstract protected function slugRules(): array;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['price', 'sale_price', 'stock'] as $field) {
            if (is_string($value = $this->input($field))) {
                $normalized[$field] = Digits::clean($value);
            }
        }

        if (is_string($slug = $this->input('slug'))) {
            $normalized['slug'] = mb_strtolower(trim($slug));
        }

        if (is_string($sku = $this->input('sku'))) {
            $normalized['sku'] = trim($sku);
        }

        // محصول دارای تنوع، قیمت و تخفیف روی خودش نداره
        if ($this->boolean('has_variants')) {
            $normalized['price'] = null;
            $normalized['sale_price'] = null;
        }

        $this->merge($normalized);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'slug' => $this->slugRules(),
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'has_variants' => ['required', 'boolean'],
            'price' => ShopRules::price(required: ! $this->boolean('has_variants')),
            'sale_price' => ShopRules::salePrice('price'),
            'stock' => ShopRules::stock(),
            'sku' => ['nullable', 'string', 'max:64', Rule::unique('shop_products', 'sku')->ignore($this->route('product'))],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:shop_categories,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'عنوان محصول را وارد کنید.',
            'title.min' => 'عنوان باید حداقل :min کاراکتر باشد.',
            'title.max' => 'عنوان نمی‌تواند بیشتر از :max کاراکتر باشد.',
            'slug.required' => 'اسلاگ انگلیسی را وارد کنید.',
            'slug.regex' => 'اسلاگ فقط می‌تواند شامل حروف کوچک انگلیسی، عدد و خط تیره باشد.',
            'slug.unique' => 'این اسلاگ قبلاً برای محصول دیگری ثبت شده است.',
            'status.required' => 'وضعیت محصول را انتخاب کنید.',
            'price.required' => 'قیمت محصول را وارد کنید.',
            'price.integer' => 'قیمت باید یک عدد صحیح (به تومان) باشد.',
            'price.min' => 'قیمت باید بیشتر از صفر باشد.',
            'sale_price.lt' => 'قیمت با تخفیف باید کمتر از قیمت اصلی باشد.',
            'sale_price.integer' => 'قیمت با تخفیف باید یک عدد صحیح (به تومان) باشد.',
            'stock.integer' => 'موجودی باید یک عدد صحیح باشد.',
            'stock.min' => 'موجودی نمی‌تواند منفی باشد.',
            'sku.unique' => 'این SKU قبلاً برای محصول دیگری ثبت شده است.',
            'category_ids.*.exists' => 'دسته‌بندی انتخاب‌شده معتبر نیست.',
        ];
    }

    public function toData(): ProductData
    {
        $data = $this->validated();

        return new ProductData(
            title: trim($data['title']),
            slug: $data['slug'],
            shortDescription: filled($data['short_description'] ?? null) ? trim($data['short_description']) : null,
            description: filled($data['description'] ?? null) ? $data['description'] : null,
            status: ProductStatus::from((int) $data['status']),
            hasVariants: (bool) $data['has_variants'],
            price: filled($data['price'] ?? null) ? (int) $data['price'] : null,
            salePrice: filled($data['sale_price'] ?? null) ? (int) $data['sale_price'] : null,
            stock: (int) ($data['stock'] ?? 0),
            sku: filled($data['sku'] ?? null) ? $data['sku'] : null,
            seoTitle: filled($data['seo_title'] ?? null) ? trim($data['seo_title']) : null,
            seoDescription: filled($data['seo_description'] ?? null) ? trim($data['seo_description']) : null,
            categoryIds: array_map('intval', $data['category_ids'] ?? []),
        );
    }
}

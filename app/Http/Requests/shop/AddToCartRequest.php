<?php

namespace App\Http\Requests\shop;

use App\Support\Shop\ShopRules;
use Illuminate\Foundation\Http\FormRequest;

/**
 * افزودن به سبد. فقط شناسه‌ها و تعداد از کاربر میاد؛ قیمت هیچ‌وقت. سازگاری تنوع با محصول
 * و موجودی توی CartService بررسی میشه.
 */
class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:shop_products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:shop_variants,id'],
            'quantity' => ShopRules::cartQuantity(),
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.exists' => 'این محصول پیدا نشد.',
            'variant_id.exists' => 'ترکیب انتخاب‌شده معتبر نیست.',
            'quantity.min' => 'تعداد باید حداقل :min باشد.',
            'quantity.max' => 'حداکثر تعداد مجاز برای هر قلم :max عدد است.',
        ];
    }
}

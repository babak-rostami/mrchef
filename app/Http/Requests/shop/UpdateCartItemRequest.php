<?php

namespace App\Http\Requests\shop;

use App\Support\Shop\ShopRules;
use Illuminate\Foundation\Http\FormRequest;

/** تغییر تعداد یک قلم سبد؛ تعداد صفر یعنی حذف. */
class UpdateCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'quantity' => ShopRules::cartQuantity(min: 0),
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.max' => 'حداکثر تعداد مجاز برای هر قلم :max عدد است.',
        ];
    }
}

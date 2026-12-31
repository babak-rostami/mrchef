<?php

namespace App\Http\Requests\shop;

use App\DTOs\Shop\ShipOrderData;
use App\Models\Shop\Order;
use App\Support\Shop\Digits;
use App\Support\Shop\ShopRules;
use Illuminate\Foundation\Http\FormRequest;

/** ثبت ارسال سفارش و ویرایش شماره رهگیری؛ شماره رهگیری اختیاریه. */
class ShipOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', Order::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($code = $this->input('tracking_code'))) {
            $this->merge(['tracking_code' => Digits::toEnglish(trim($code))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'tracking_code' => ShopRules::trackingCode(),
        ];
    }

    public function messages(): array
    {
        return [
            'tracking_code.max' => 'شماره رهگیری نمی‌تواند بیشتر از :max کاراکتر باشد.',
            'tracking_code.regex' => 'شماره رهگیری فقط می‌تواند شامل حروف انگلیسی، عدد و - _ . باشد.',
        ];
    }

    public function toData(): ShipOrderData
    {
        return new ShipOrderData(filled($this->validated('tracking_code')) ? $this->validated('tracking_code') : null);
    }
}

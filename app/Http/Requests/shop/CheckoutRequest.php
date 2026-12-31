<?php

namespace App\Http\Requests\shop;

use App\DTOs\Shop\CheckoutData;
use App\Http\Requests\Concerns\NormalizesProfileInput;
use App\Support\Shop\Digits;
use App\Support\Shop\ShopRules;
use Illuminate\Foundation\Http\FormRequest;

/**
 * فرم تسویه حساب. فقط نام، موبایل و آدرس اجباری‌اند؛ کد پستی و توضیحات اختیاری‌اند.
 * نرمال‌سازی شماره موبایل از همون trait پروفایل میاد (ارقام فارسی، +98 و ...).
 */
class CheckoutRequest extends FormRequest
{
    use NormalizesProfileInput;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        if (is_string($name = $this->input('recipient_name'))) {
            $normalized['recipient_name'] = trim(preg_replace('/\s+/u', ' ', $name));
        }

        if (is_string($mobile = $this->input('recipient_mobile'))) {
            $normalized['recipient_mobile'] = $this->normalizePhone($mobile);
        }

        if (is_string($postalCode = $this->input('postal_code'))) {
            $normalized['postal_code'] = Digits::toEnglish(trim($postalCode));
        }

        $this->merge($normalized);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'checkout_token' => ['required', 'uuid'],
            'recipient_name' => ['required', 'string', 'min:3', 'max:100'],
            'recipient_mobile' => ShopRules::mobile(),
            'address' => ['required', 'string', 'min:15', 'max:600'],
            'postal_code' => ShopRules::postalCode(),
            'customer_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'recipient_name.required' => 'نام و نام خانوادگی گیرنده را وارد کنید.',
            'recipient_name.min' => 'نام گیرنده باید حداقل :min کاراکتر باشد.',
            'recipient_mobile.required' => 'شماره موبایل را وارد کنید.',
            'recipient_mobile.regex' => 'شماره موبایل باید به‌صورت 09123456789 باشد.',
            'address.required' => 'آدرس کامل را وارد کنید.',
            'address.min' => 'آدرس را کامل‌تر بنویسید (استان، شهر، خیابان، پلاک و ...).',
            'address.max' => 'آدرس نمی‌تواند بیشتر از :max کاراکتر باشد.',
            'postal_code.digits' => 'کد پستی باید ۱۰ رقم باشد (یا خالی بگذارید).',
            'customer_note.max' => 'توضیحات نمی‌تواند بیشتر از :max کاراکتر باشد.',
        ];
    }

    public function toData(): CheckoutData
    {
        $data = $this->validated();

        return new CheckoutData(
            checkoutToken: $data['checkout_token'],
            recipientName: $data['recipient_name'],
            recipientMobile: $data['recipient_mobile'],
            address: $data['address'],
            postalCode: filled($data['postal_code'] ?? null) ? $data['postal_code'] : null,
            customerNote: filled($data['customer_note'] ?? null) ? trim($data['customer_note']) : null,
        );
    }
}

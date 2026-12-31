<?php

namespace App\Http\Requests\shop;

use App\Enums\Shop\OrderStatus;
use App\Models\Shop\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * تغییر وضعیت سفارش توسط ادمین. فقط وضعیت‌های قابل‌انتخاب دستی مجازن (OrderStatus::adminSelectable)؛
 * مجاز بودن جابه‌جایی از وضعیت فعلی رو OrderStatusService بررسی می‌کنه.
 */
class ChangeOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', Order::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(OrderStatus::class)->only(OrderStatus::adminSelectable())],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'وضعیت جدید را انتخاب کنید.',
            'status.enum' => 'وضعیت انتخاب‌شده معتبر نیست.',
        ];
    }

    public function toStatus(): OrderStatus
    {
        return OrderStatus::from($this->validated('status'));
    }
}

<?php

namespace App\Http\Requests\shop;

use App\Models\Shop\Order;
use Illuminate\Foundation\Http\FormRequest;

/** یادداشت داخلی ادمین روی سفارش؛ فقط برای ادمین‌ها دیده میشه و هیچ‌وقت به مشتری نمیرسه. */
class StoreOrderNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', Order::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($body = $this->input('body'))) {
            $this->merge(['body' => trim($body)]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'body.required' => 'متن یادداشت را بنویسید.',
            'body.min' => 'یادداشت باید حداقل :min کاراکتر باشد.',
            'body.max' => 'یادداشت نمی‌تواند بیشتر از :max کاراکتر باشد.',
        ];
    }
}

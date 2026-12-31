<?php

namespace App\Http\Requests\shop;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** مقدار یک ویژگی (مثلاً «۱ لیتر»)؛ توی هر ویژگی یکتاست. */
class AttributeValueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'value' => [
                'required',
                'string',
                'max:100',
                Rule::unique('shop_attribute_values', 'value')
                    ->where('attribute_id', $this->route('attribute'))
                    ->ignore($this->route('value')),
            ],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'value.required' => 'مقدار را وارد کنید.',
            'value.unique' => 'این مقدار قبلاً برای همین ویژگی ثبت شده است.',
            'value.max' => 'مقدار نمی‌تواند بیشتر از :max کاراکتر باشد.',
        ];
    }
}

<?php

namespace App\Http\Requests\shop;

use Illuminate\Foundation\Http\FormRequest;

/** ویرایش ویژگی: فقط نام و ترتیب نمایش. */
class UpdateAttributeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return ['name.required' => 'نام ویژگی را وارد کنید.'];
    }
}

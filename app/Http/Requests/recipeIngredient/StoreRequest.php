<?php

namespace App\Http\Requests\recipeIngredient;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ingredient_id' => 'required|exists:ingredients,id',
            // واحد باید برای همین ماده اولیه تعریف شده باشه (جدول ingredient_units)؛
            // وگرنه وزن واحد برای محاسبه‌ی کالری/وزن نامعلومه. قبلاً فقط فرم (سلکت
            // پویا) این رو رعایت می‌کرد و سرور هر unit_id موجودی رو قبول می‌کرد.
            'unit_id' => [
                'bail',
                'required',
                'exists:units,id',
                Rule::exists('ingredient_units', 'unit_id')
                    ->where(fn($query) => $query->where('ingredient_id', $this->input('ingredient_id'))),
            ],
            'amount' => 'required|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'unit_id.exists' => 'این واحد اندازه‌گیری برای این ماده اولیه تعریف نشده است.',
        ];
    }
}

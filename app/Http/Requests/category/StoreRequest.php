<?php

namespace App\Http\Requests\category;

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
            'priority' => 'required|numeric|min:1',
            'name' => 'required|string|max:40',
            'title' => 'required|string|max:40',
            'name_en' => 'required|string|max:40',
            'description' => 'required|string',
            'body'           => 'nullable|string',
            'image' => 'nullable|image|mimes:jpg,png,jpeg,webp|max:8000',
            'parent_id' => 'nullable|exists:categories,id',
            'slug' => [
                'required',
                'string',
                'max:40',
                Rule::unique('categories', 'slug'),
            ],
        ];
    }
}

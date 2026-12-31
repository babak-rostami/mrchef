<?php

namespace App\Http\Requests\shop;

use App\DTOs\Shop\InfoAttributeData;
use Illuminate\Foundation\Http\FormRequest;

/** ویژگی‌های اطلاعاتی محصول: info[شناسه‌ی ویژگی][value_id] یا info[شناسه‌ی ویژگی][text] */
class SyncInfoAttributesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'info' => ['nullable', 'array'],
            'info.*.value_id' => ['nullable', 'integer'],
            'info.*.text' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['info.*.text.max' => 'مقدار هر ویژگی نمی‌تواند بیشتر از :max کاراکتر باشد.'];
    }

    /** @return list<InfoAttributeData> */
    public function toData(): array
    {
        $rows = [];

        foreach ((array) ($this->validated()['info'] ?? []) as $attributeId => $row) {
            if (! ctype_digit((string) $attributeId)) {
                continue;
            }

            $rows[] = new InfoAttributeData(
                attributeId: (int) $attributeId,
                valueId: filled($row['value_id'] ?? null) ? (int) $row['value_id'] : null,
                valueText: filled($row['text'] ?? null) ? (string) $row['text'] : null,
            );
        }

        return $rows;
    }
}

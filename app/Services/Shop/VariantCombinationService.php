<?php

namespace App\Services\Shop;

/**
 * کلید قطعی هر ترکیب و تولید خودکار همه‌ی ترکیب‌های ممکن (ضرب دکارتی مقدارهای ویژگی‌های انتخابی).
 */
final class VariantCombinationService
{
    /**
     * کلید یکتای یک ترکیب؛ مستقل از ترتیب ورودی. مثلاً [2 => 7, 1 => 3] → "1:3-2:7"
     *
     * @param  array<int, int>  $valueIdByAttributeId  شناسه‌ی ویژگی => شناسه‌ی مقدار
     */
    public function keyFor(array $valueIdByAttributeId): string
    {
        ksort($valueIdByAttributeId);

        $pairs = [];
        foreach ($valueIdByAttributeId as $attributeId => $valueId) {
            $pairs[] = "{$attributeId}:{$valueId}";
        }

        return implode('-', $pairs);
    }

    /**
     * همه‌ی ترکیب‌های ممکن. ویژگی‌ای که مقداری براش انتخاب نشده نادیده گرفته میشه.
     *
     * @param  array<int, list<int>>  $valueIdsByAttributeId  شناسه‌ی ویژگی => مقدارهای انتخاب‌شده
     * @return list<array<int, int>> هر ترکیب = شناسه‌ی ویژگی => شناسه‌ی مقدار
     */
    public function generate(array $valueIdsByAttributeId): array
    {
        ksort($valueIdsByAttributeId);

        $combinations = [[]];

        foreach ($valueIdsByAttributeId as $attributeId => $valueIds) {
            $valueIds = array_values(array_unique($valueIds));

            if ($valueIds === []) {
                continue;
            }

            $next = [];
            foreach ($combinations as $combination) {
                foreach ($valueIds as $valueId) {
                    $next[] = $combination + [$attributeId => $valueId];
                }
            }
            $combinations = $next;
        }

        return $combinations === [[]] ? [] : $combinations;
    }
}

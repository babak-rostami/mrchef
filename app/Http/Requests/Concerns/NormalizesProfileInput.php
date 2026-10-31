<?php

namespace App\Http\Requests\Concerns;

/**
 * نرمال‌سازی مشترکِ فیلدهای پروفایل (هم فرم خودِ کاربر، هم فرم ادمین).
 */
trait NormalizesProfileInput
{
    /**
     * فاصله‌ی اضافی، ایمیل/نام کاربری lowercase، ارقام فارسی/عربی شماره تلفن.
     * فقط فیلدهایی که واقعاً رشته ارسال شده‌ن برگردونده میشن.
     *
     * @param  list<string>  $fields
     * @return array<string, string>
     */
    protected function normalizeProfileFields(array $fields = ['name', 'email', 'phone', 'about']): array
    {
        $normalized = [];

        foreach ($fields as $field) {
            $value = $this->input($field);

            if (! is_string($value)) {
                continue;
            }

            $normalized[$field] = match ($field) {
                'name' => trim(preg_replace('/\s+/u', ' ', $value)),
                'email', 'username' => mb_strtolower(trim($value)),
                'phone' => $this->normalizePhone($value),
                default => trim($value),
            };
        }

        return $normalized;
    }

    /**
     * ارقام فارسی/عربی → انگلیسی، حذف فاصله و خط تیره، و تبدیل +98 / 0098 / 98 به 0
     */
    protected function normalizePhone(string $phone): string
    {
        $phone = strtr($phone, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        $phone = preg_replace('/[\s\-\(\)]/u', '', $phone);

        if (preg_match('/^(?:\+98|0098|98)(9\d{9})$/', $phone, $matches)) {
            return '0' . $matches[1];
        }

        return $phone;
    }
}

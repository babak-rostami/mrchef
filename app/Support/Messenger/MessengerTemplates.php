<?php

namespace App\Support\Messenger;

use InvalidArgumentException;

/**
 * تنها محل ساخت متن پیام‌ها. خودِ متن‌ها توی lang/fa/messenger.php هستن؛
 * برای عوض‌کردن هر پیام فقط همون فایل رو ویرایش کنید.
 *
 * جای‌نگهدارها به شکل {name} هستن و با strtr جایگزین میشن؛ یعنی اگه مقدار یکی از
 * فیلدها (مثلاً اسم کاربر) خودش شامل «{url}» باشه، دوباره جایگزین نمیشه.
 */
class MessengerTemplates
{
    public const LOCALE = 'fa';

    /**
     * @param  array<string, mixed>  $data
     */
    public static function render(string $key, array $data = []): string
    {
        $template = self::template($key);

        $replace = [];
        foreach ($data as $name => $value) {
            $replace['{' . $name . '}'] = is_scalar($value) ? (string) $value : '';
        }

        return strtr($template, $replace);
    }

    /** @throws InvalidArgumentException اگه قالب تعریف نشده باشه */
    public static function assertExists(string $key): void
    {
        self::template($key);
    }

    private static function template(string $key): string
    {
        $template = trans("messenger.{$key}", [], self::LOCALE);

        if (! is_string($template) || $template === "messenger.{$key}") {
            throw new InvalidArgumentException("قالب پیام «{$key}» در lang/fa/messenger.php تعریف نشده است.");
        }

        return $template;
    }
}

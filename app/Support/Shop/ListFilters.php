<?php

namespace App\Support\Shop;

use Illuminate\Http\Request;

/** خواندن امن فیلترهای GET صفحه‌های لیست پنل ادمین؛ مقدار آرایه یا غیرمنتظره نادیده گرفته میشه. */
final class ListFilters
{
    public static function text(Request $request, string $key, int $maxLength = 100): string
    {
        $value = $request->query($key);

        return is_string($value) ? mb_substr(trim($value), 0, $maxLength) : '';
    }

    /** @param list<string> $allowed */
    public static function choice(Request $request, string $key, array $allowed): string
    {
        $value = $request->query($key);

        return is_string($value) && in_array($value, $allowed, true) ? $value : '';
    }

    public static function id(Request $request, string $key): ?int
    {
        $value = $request->query($key);

        return is_string($value) && ctype_digit($value) && $value !== '' ? (int) $value : null;
    }

    /**
     * متن جستجو رو برای LIKE امن می‌کنه (%، _ و خودِ کاراکتر escape معنای ویژه ندارن). همیشه همراه
     * `ESCAPE '!'` استفاده بشه؛ برخلاف بک‌اسلش، این روش روی SQLite، MySQL و PostgreSQL یکسان کار می‌کنه.
     */
    public static function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}

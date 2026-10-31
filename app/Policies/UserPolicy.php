<?php

namespace App\Policies;

use App\Models\User;

/**
 * مجوز عملیات «حساب من» (کاربر عادی) و «مدیریت کاربران» (ادمین).
 * Policy فقط می‌گه «کی به چی دسترسی داره»؛
 * اعتبارسنجی مقادیر ورودی کار Form Requestهاست، نه این‌جا.
 */
class UserPolicy
{
    /** ویرایش اطلاعات پروفایل: فقط صاحب حساب */
    public function updateProfile(User $user, User $target): bool
    {
        return $user->is($target);
    }

    /** تغییر تصویر پروفایل: فقط صاحب حساب */
    public function updateAvatar(User $user, User $target): bool
    {
        return $user->is($target);
    }

    /** مشاهده‌ی لیست نظرات: فقط نظرات خودِ کاربر */
    public function viewComments(User $user, User $target): bool
    {
        return $user->is($target);
    }

    /** درخواست ایمیل فعال‌سازی: فقط برای ایمیل حساب خودش */
    public function sendEmailVerification(User $user, User $target): bool
    {
        return $user->is($target);
    }

    /**
     * مدیریت کاربران توی پنل ادمین (لیست، بررسی، تایید، ویرایش).
     * به‌صورت can('manage', User::class) صدا زده میشه.
     */
    public function manage(User $user): bool
    {
        return $user->hasRole('admin');
    }
}

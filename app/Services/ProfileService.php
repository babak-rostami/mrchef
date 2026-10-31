<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Arr;

class ProfileService
{
    /**
     * فقط فیلدهای مجاز رو (از داده‌ی اعتبارسنجی‌شده) روی کاربر اعمال می‌کنه.
     * اگه چیزی واقعاً تغییر کرده باشه:
     *  - کاربر برای بررسی ادمین علامت می‌خوره (profile_review_status)
     *  - اگه ایمیل عوض شده باشه، تایید ایمیل دوباره صفر میشه
     *
     * @param  array<string, mixed>  $data
     * @return array{changed: bool, email_changed: bool}
     */
    public function update(User $user, array $data): array
    {
        $user->fill(Arr::only($data, ['name', 'email', 'phone', 'about']));

        $changed = $user->isDirty();
        $emailChanged = $user->isDirty('email');

        if ($changed) {
            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            $user->profile_review_status = User::PROFILE_REVIEW_PENDING;
            $user->profile_changed_at = now();
            $user->save();
        }

        return ['changed' => $changed, 'email_changed' => $emailChanged];
    }
}

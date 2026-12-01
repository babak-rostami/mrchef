<?php

namespace App\Services;

use App\Models\User;
use App\Services\Messenger\SiteNotifier;
use Illuminate\Support\Arr;

class ProfileService
{
    public function __construct(private SiteNotifier $notifier) {}

    /**
     * فقط فیلدهای مجاز رو (از داده‌ی اعتبارسنجی‌شده) روی کاربر اعمال می‌کنه.
     * اگه چیزی واقعاً تغییر کرده باشه:
     *  - کاربر برای بررسی ادمین علامت می‌خوره (profile_review_status)
     *  - اگه ایمیل عوض شده باشه، تایید ایمیل دوباره صفر میشه
     *  - اگه کاربر تازه وارد صف بررسی شده، ادمین‌ها خبردار میشن (اعلان تلگرام/بله)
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
            $wasPending = (int) $user->profile_review_status === User::PROFILE_REVIEW_PENDING;

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            $user->profile_review_status = User::PROFILE_REVIEW_PENDING;
            $user->profile_changed_at = now();
            $user->save();

            // فقط لحظه‌ی «ورود به صف»؛ ویرایش‌های بعدیِ کاربری که از قبل توی صفه اعلان تکراری نمیده
            if (! $wasPending) {
                $this->notifier->profileAwaitingReview($user);
            }
        }

        return ['changed' => $changed, 'email_changed' => $emailChanged];
    }
}

<?php

namespace App\Services;

use App\Models\User;
use App\Services\Messenger\SiteNotifier;
use Illuminate\Http\UploadedFile;
use Throwable;

/**
 * تغییر تصویر پروفایل با ImageUploadService.
 *
 * ترتیب کار عمداً این‌طوریه:
 *  ۱) عکس جدید آپلود میشه (اگه شکست بخوره، هیچ‌چیز عوض نمیشه و عکس قبلی سر جاشه)
 *  ۲) مسیر جدید توی دیتابیس ذخیره میشه (اگه شکست بخوره، فایل‌های جدید پاک میشن)
 *  ۳) فقط بعد از موفقیت کامل، عکس و تامبنیلِ قبلی حذف میشن
 *
 * از ImageUploadService::replace استفاده نمی‌کنیم چون روی «همون مسیر قبلی» بازنویسی
 * می‌کنه؛ اینجا هر آپلود یه نام و URL جدید داره (نام کاربری + زمان) و مرورگر
 * هیچ‌وقت عکس کش‌شده‌ی قدیمی رو نشون نمیده (Cache Busting).
 */
class AvatarService
{
    public function __construct(
        private ImageUploadService $images,
        private SiteNotifier $notifier,
    ) {}

    public function replace(User $user, UploadedFile $file): void
    {
        $oldPath = $user->image;
        $oldThumbPath = $oldPath ? $user->thumb_path : null;
        $wasPending = (int) $user->profile_review_status === User::PROFILE_REVIEW_PENDING;

        $newPath = $this->images->upload(
            $file,
            User::IMAGE_DIRECTORY,
            array_merge(User::IMAGE_UPLOAD_OPTIONS, ['filename' => $this->filename($user)])
        );

        try {
            // فیلدهای حساس توی $fillable نیستن، پس عمداً با forceFill و فقط از کد سرور
            $user->forceFill([
                'image' => $newPath,
                'profile_review_status' => User::PROFILE_REVIEW_PENDING,
                'profile_changed_at' => now(),
            ])->save();
        } catch (Throwable $e) {
            $this->images->delete($newPath);
            $this->images->delete($user->thumb_path);

            throw $e;
        }

        if ($oldPath && $oldPath !== $newPath) {
            $this->images->delete($oldPath);
            $this->images->delete($oldThumbPath);
        }

        // فقط لحظه‌ی «ورود به صف بررسی» به ادمین‌ها خبر میدیم
        if (! $wasPending) {
            $this->notifier->profileAwaitingReview($user);
        }
    }

    /** قفل مشترکِ بین همه‌ی تب‌ها/مرورگرها برای جلوگیری از دو آپلود هم‌زمان یک کاربر */
    public static function lockKey(User $user): string
    {
        return 'dashboard:avatar:' . $user->getKey();
    }

    /** نام فایل = نام کاربری + زمان (ImageUploadService خودش slug و یکتاسازی می‌کنه) */
    private function filename(User $user): string
    {
        $base = filled($user->username) ? $user->username : 'user-' . $user->getKey();

        return $base . '-' . now()->getTimestamp();
    }
}

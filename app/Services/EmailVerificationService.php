<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * ارسال ایمیل فعال‌سازی با کنترل کامل سمت سرور.
 *
 * دو زمان کاملاً جدا از هم:
 *  - فاصله‌ی مجاز بین دو ارسال:  config('auth.verification.resend_after')  (ثانیه)
 *  - مدت اعتبار خودِ لینک:       config('auth.verification.expire')        (دقیقه)
 *
 * - قفل اتمیک (Cache::lock) جلوی درخواست‌های هم‌زمان (چند تب / کلیک سریع) رو می‌گیره.
 * - زمان cooldown توی Cache (مشترک بین همه‌ی تب‌ها و مرورگرها) نگه داشته میشه، پس رفرش
 *   یا مرورگر دیگه دورش نمی‌زنه. به ایمیل فعلی گره خورده؛ با عوض شدن ایمیل، برای
 *   ایمیل جدید میشه درخواست داد (سقف دقیقه‌ای/ساعتی توی RateLimiter روت هنوز اعمال میشه).
 * - اگه ارسال شکست بخوره، cooldown ثبت نمیشه تا کاربر بتونه دوباره تلاش کنه.
 */
class EmailVerificationService
{
    public const SENT = 'sent';
    public const COOLDOWN = 'cooldown';
    public const BUSY = 'busy';
    public const ALREADY_VERIFIED = 'already_verified';
    public const FAILED = 'failed';

    /** فاصله‌ی مجاز بین دو ارسال (ثانیه)؛ حداقل ۳۰ ثانیه */
    public function resendInterval(): int
    {
        return max(30, (int) config('auth.verification.resend_after', 120));
    }

    /** چند ثانیه‌ی دیگه تا ارسال مجدد (۰ = همین الان مجازه) */
    public function remainingSeconds(User $user): int
    {
        $nextAllowedAt = Cache::get($this->cooldownKey($user));

        return $nextAllowedAt ? max(0, (int) $nextAllowedAt - now()->getTimestamp()) : 0;
    }

    /**
     * @return array{status: string, retry_after: int}
     */
    public function send(User $user): array
    {
        if ($user->hasVerifiedEmail()) {
            return ['status' => self::ALREADY_VERIFIED, 'retry_after' => 0];
        }

        $lock = Cache::lock(self::lockKey($user), 15);

        if (! $lock->get()) {
            return ['status' => self::BUSY, 'retry_after' => 5];
        }

        try {
            $remaining = $this->remainingSeconds($user);

            if ($remaining > 0) {
                return ['status' => self::COOLDOWN, 'retry_after' => $remaining];
            }

            try {
                $user->sendEmailVerificationNotification();
            } catch (Throwable $e) {
                // جزئیات فنی فقط توی لاگ؛ به کاربر نشون داده نمیشه
                report($e);

                return ['status' => self::FAILED, 'retry_after' => 0];
            }

            $interval = $this->resendInterval();

            Cache::put($this->cooldownKey($user), now()->addSeconds($interval)->getTimestamp(), $interval);

            return ['status' => self::SENT, 'retry_after' => $interval];
        } finally {
            $lock->release();
        }
    }

    public static function lockKey(User $user): string
    {
        return 'email-verification:lock:' . $user->getKey();
    }

    private function cooldownKey(User $user): string
    {
        return 'email-verification:cooldown:' . $user->getKey() . ':' . sha1($user->getEmailForVerification());
    }
}

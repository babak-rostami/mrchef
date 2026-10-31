<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\EmailVerificationService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EmailVerificationController extends Controller
{
    public function __construct(private EmailVerificationService $verification) {}

    /**
     * درخواست AJAX ارسال ایمیل فعال‌سازی. تمام محدودیت‌ها (cooldown، قفل هم‌زمانی،
     * سقف درخواست) سمت سرورن؛ زمان باقی‌مانده‌ای که JS نشون میده فقط برای تجربه‌ی کاربریه.
     */
    public function send(Request $request): JsonResponse
    {
        $user = $request->user();

        Gate::authorize('sendEmailVerification', $user);

        $result = $this->verification->send($user);
        $retryAfter = $result['retry_after'];

        return match ($result['status']) {
            EmailVerificationService::SENT => response()->json([
                'message' => 'ایمیل فعال‌سازی ارسال شد. صندوق ورودی و پوشه‌ی اسپم را بررسی کنید.',
                'retry_after' => $retryAfter,
            ]),

            EmailVerificationService::COOLDOWN => response()->json([
                'message' => 'برای ارسال مجدد ایمیل باید ' . $this->formatDuration($retryAfter) . ' صبر کنید.',
                'retry_after' => $retryAfter,
            ], 429, ['Retry-After' => $retryAfter]),

            EmailVerificationService::BUSY => response()->json([
                'message' => 'درخواست قبلی شما در حال پردازش است. چند لحظه صبر کنید.',
                'retry_after' => $retryAfter,
            ], 429, ['Retry-After' => $retryAfter]),

            EmailVerificationService::ALREADY_VERIFIED => response()->json([
                'message' => 'ایمیل شما قبلاً تأیید شده است.',
                'verified' => true,
            ], 409),

            // پیام موفقیت کاذب نمایش داده نمیشه؛ خطای فنی توی لاگ ثبت شده
            default => response()->json([
                'message' => 'ارسال ایمیل با مشکل مواجه شد. چند دقیقه دیگر دوباره تلاش کنید.',
            ], 503),
        };
    }

    /**
     * لینک تایید ایمیل (GET امضاشده‌ی استاندارد لاراول، route name: verification.verify).
     *
     * ۱) امضا و زمان اعتبار لینک (hasValidSignature)
     * ۲) لینک باید مال همین کاربرِ لاگین‌شده باشه
     * ۳) hash لینک باید با ایمیل «فعلی» کاربر بخونه (اگه ایمیل عوض شده باشه لینک قدیمی باطله)
     * ۴) کلیک مجدد روی لینکِ تاییدشده بی‌خطره
     */
    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = $request->user();

        if (! $request->hasValidSignature()) {
            return $this->failed('لینک فعال‌سازی نامعتبر است یا منقضی شده. از داشبورد دوباره ایمیل فعال‌سازی دریافت کنید.');
        }

        if (! hash_equals((string) $user->getKey(), $id)) {
            return $this->failed('این لینک برای حساب کاربری فعلی شما معتبر نیست. با حساب درست وارد شوید یا ایمیل جدید دریافت کنید.');
        }

        if (! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return $this->failed('این لینک برای ایمیل قبلی شما صادر شده بود. از داشبورد ایمیل فعال‌سازی جدید دریافت کنید.');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('dashboard.index')->with('info', 'ایمیل شما قبلاً تأیید شده است.');
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect()->route('dashboard.index')->with('success', 'ایمیل شما با موفقیت تأیید شد.');
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('dashboard.index')->with('error', $message);
    }

    private function formatDuration(int $seconds): string
    {
        return $seconds >= 60
            ? ceil($seconds / 60) . ' دقیقه'
            : $seconds . ' ثانیه';
    }
}

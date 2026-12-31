<?php

namespace App\Support\Shop;

use App\Models\User;
use App\Services\EmailVerificationService;

/**
 * داده‌ی مشترکِ layout داشبورد (کارت پروفایل، هشدار ایمیل و هشدار اعلان‌ها) برای صفحه‌های داشبورد
 * که خارج از DashboardController ساخته میشن (مثل «سفارش‌های من»). همون سه کلیدی که
 * DashboardController::baseData می‌سازه.
 */
final class DashboardData
{
    public function __construct(private EmailVerificationService $emailVerification) {}

    /** @return array{user: User, emailVerifyRemaining: int, hasMessengerAccount: bool} */
    public function for(User $user): array
    {
        return [
            'user' => $user,
            'emailVerifyRemaining' => $user->hasVerifiedEmail() ? 0 : $this->emailVerification->remainingSeconds($user),
            'hasMessengerAccount' => $user->messengerAccounts()->exists(),
        ];
    }
}

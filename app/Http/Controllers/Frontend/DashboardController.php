<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\comment\UserCommentService;
use App\Services\EmailVerificationService;
use App\Services\Messenger\MessengerLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * صفحات داشبورد کاربر. همه‌ی صفحات فقط برای «کاربرِ لاگین‌شده» و فقط درباره‌ی
 * خودِ همون کاربرن؛ هیچ شناسه‌ای از فرانت گرفته نمیشه.
 */
class DashboardController extends Controller
{
    public function __construct(
        private EmailVerificationService $emailVerification,
        private UserCommentService $userComments,
        private MessengerLinkService $messengers,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('dashboard.index', $this->baseData($user) + [
            'commentsCount' => $user->comments()->count(),
        ]);
    }

    public function edit(Request $request): View
    {
        return view('dashboard.edit', $this->baseData($request->user()));
    }

    public function comments(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        Gate::authorize('viewComments', $user);

        $comments = $this->userComments->paginate($user);

        // شماره‌ی صفحه‌ی بیشتر از آخرین صفحه: به‌جای «بدون نظر»، به آخرین صفحه می‌بریم
        if ($comments->isEmpty() && $comments->total() > 0) {
            return redirect()->route('dashboard.comments', ['page' => $comments->lastPage()]);
        }

        return view('dashboard.comments', $this->baseData($user) + ['comments' => $comments]);
    }

    /**
     * «اعلان‌ها و راه‌های ارتباطی»: کارت تلگرام و بله. وضعیت اتصال از دیتابیس خونده میشه.
     */
    public function notifications(Request $request): View
    {
        $user = $request->user();

        return view('dashboard.notifications', $this->baseData($user) + [
            'messengers' => $this->messengers->overview($user),
            'linkTtl' => $this->messengers->tokenTtlMinutes(),
        ]);
    }

    /**
     * داده‌ی مشترکِ همه‌ی صفحات داشبورد (هشدار تایید ایمیل و هشدار «اعلان‌ها فعال نیستند»
     * توی همه‌ی صفحات نشون داده میشن).
     *
     * @return array<string, mixed>
     */
    private function baseData(User $user): array
    {
        return [
            'user' => $user,
            'emailVerifyRemaining' => $user->hasVerifiedEmail()
                ? 0
                : $this->emailVerification->remainingSeconds($user),
            'hasMessengerAccount' => $user->messengerAccounts()->exists(),
        ];
    }
}

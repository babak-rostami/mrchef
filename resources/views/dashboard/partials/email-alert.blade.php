{{-- هشدار تایید نشدن ایمیل. اگه ایمیل تایید شده باشه اصلاً رندر نمیشه.
     با تغییر ایمیل، email_verified_at دوباره null میشه و این هشدار دوباره نشون داده میشه.
     مقدار data-remaining از سرور میاد (cooldown واقعی)؛ JS فقط شمارش معکوس رو نشون میده. --}}
@unless ($user->hasVerifiedEmail())
    <section id="email-verify-alert" aria-label="تأیید ایمیل"
        class="bg-yellow-50 border border-yellow-300 text-yellow-800 rounded-2xl p-4 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center gap-3">

            <div class="flex-1 min-w-0">
                <p class="font-bold">
                    <i class="fa fa-triangle-exclamation ml-1" aria-hidden="true"></i>
                    ایمیل شما هنوز تأیید نشده است
                </p>
                <p class="text-sm mt-1 leading-relaxed">
                    برای امنیت حساب و دریافت اطلاعیه‌ها، ایمیل
                    <span dir="ltr" class="font-medium break-all">{{ $user->email }}</span>
                    را تأیید کنید.
                </p>
            </div>

            <button type="button" data-email-verify-btn data-url="{{ route('dashboard.email-verification.send') }}"
                data-remaining="{{ $emailVerifyRemaining }}"
                class="shrink-0 flex items-center justify-center gap-2 bg-yellow-500 hover:bg-yellow-600 text-white font-medium px-5 py-2.5 rounded-2xl transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                <i data-email-verify-spinner class="hidden fa fa-spinner fa-spin" aria-hidden="true"></i>
                <span data-email-verify-label>ارسال ایمیل فعال‌سازی</span>
            </button>
        </div>

        <p data-email-verify-feedback role="status" aria-live="polite" class="hidden mt-3 text-sm rounded-xl px-3 py-2"></p>
    </section>
@endunless

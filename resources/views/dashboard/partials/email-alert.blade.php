{{-- هشدار تایید نشدن ایمیل. اگه ایمیل تایید شده باشه اصلاً رندر نمیشه.
با تغییر ایمیل، email_verified_at دوباره null میشه و این هشدار دوباره نشون داده میشه.
مقدار data-remaining از سرور میاد (cooldown واقعی)؛ JS فقط شمارش معکوس رو نشون میده. --}}
@unless ($user->hasVerifiedEmail())
    <section id="email-verify-alert" aria-label="تأیید ایمیل"
        class="bg-amber-50/80 border border-amber-200 text-amber-900 rounded-2xl p-4 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center gap-4">

            <div class="flex items-start gap-3 flex-1 min-w-0">
                <span aria-hidden="true"
                    class="w-10 h-10 shrink-0 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center">
                    <i class="fa fa-envelope"></i>
                </span>
                <div class="min-w-0">
                    <p class="font-bold text-amber-900">ایمیل شما هنوز تأیید نشده است</p>
                    <p class="text-sm mt-1 leading-relaxed text-amber-800">
                        برای امنیت حساب و دریافت اطلاعیه‌ها، ایمیل
                        <span dir="ltr" class="font-semibold break-all">{{ $user->email }}</span>
                        را تأیید کنید.
                    </p>
                </div>
            </div>

            <button type="button" data-email-verify-btn data-url="{{ route('dashboard.email-verification.send') }}"
                data-remaining="{{ $emailVerifyRemaining }}"
                class="shrink-0 flex items-center justify-center gap-2 bg-amber-500 hover:bg-amber-600 text-white text-sm font-medium px-5 py-2.5 rounded-xl shadow-sm shadow-amber-500/20 transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                <i data-email-verify-spinner class="hidden fa fa-spinner fa-spin" aria-hidden="true"></i>
                <span data-email-verify-label>ارسال ایمیل فعال‌سازی</span>
            </button>
        </div>

        <p data-email-verify-feedback role="status" aria-live="polite" class="hidden mt-3 text-sm rounded-xl px-3 py-2"></p>
    </section>
@endunless
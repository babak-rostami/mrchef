{{-- هشدار «اعلان‌های شما فعال نیستند». وضعیت از دیتابیس میاد ($hasMessengerAccount از DashboardController).
اگه حداقل یکی از حساب‌های تلگرام/بله متصل باشه اصلاً رندر نمیشه. توی خودِ صفحه‌ی تنظیم اعلان‌ها
هم نشون داده نمیشه (لینکش به همون صفحه‌ست). کل کارت لینکه. --}}
@if (!($hasMessengerAccount ?? true) && !request()->routeIs('dashboard.notifications'))
    <a id="messenger-alert" href="{{ route('dashboard.notifications') }}"
        aria-label="اعلان‌های شما فعال نیستند؛ تنظیم روش‌های دریافت اعلان"
        class="group block bg-blue-50/80 border border-blue-200 text-blue-900 rounded-2xl p-4 mb-6 hover:bg-blue-50 hover:border-blue-300 transition">
        <div class="flex flex-col sm:flex-row sm:items-center gap-4">

            <div class="flex items-start gap-3 flex-1 min-w-0">
                <span aria-hidden="true"
                    class="w-10 h-10 shrink-0 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                    <i class="fa fa-bell-slash"></i>
                </span>
                <div class="min-w-0">
                    <p class="font-bold">اعلان‌های شما فعال نیستند</p>
                    <p class="text-sm mt-1 leading-relaxed text-blue-800">
                        برای دریافت اعلان‌ها، حساب تلگرام یا بله خود را متصل کنید.
                    </p>
                </div>
            </div>

            <span
                class="shrink-0 flex items-center justify-center gap-2 bg-blue-600 group-hover:bg-blue-700 text-white font-medium px-5 py-2.5 rounded-xl text-sm shadow-sm shadow-blue-600/20 transition">
                تنظیم روش‌های دریافت اعلان
                <i class="fa fa-arrow-left text-xs group-hover:-translate-x-0.5 transition" aria-hidden="true"></i>
            </span>
        </div>
    </a>
@endif
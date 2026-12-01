{{-- مودال فعال‌سازی / تغییر حساب. رفتارش توی resources/js/dashboard/messengers.js
(هر panel با data-panel، فقط یکیشون در هر لحظه دیده میشه) --}}
@php
    $key = $messenger['provider']->value;
    $label = $messenger['provider']->label();
    $isLinked = $messenger['linked'];
    $isTelegram = $key === 'telegram';
@endphp

@if ($messenger['configured'])
    <x-modal id="messenger-{{ $key }}">
        <div class="mx-auto w-full max-w-xl" data-messenger-modal="{{ $key }}"
            data-link-url="{{ route('dashboard.messengers.link', $key) }}">

            <div class="flex items-center gap-3 mb-4">
                <span aria-hidden="true"
                    class="w-11 h-11 shrink-0 rounded-2xl flex items-center justify-center text-white {{ $isTelegram ? 'bg-gradient-to-br from-sky-400 to-sky-600 text-xl' : 'bg-gradient-to-br from-green-500 to-green-700 text-xs font-black' }}">
                    @if ($isTelegram)
                        <i class="fab fa-telegram-plane"></i>
                    @else
                        بله
                    @endif
                </span>
                <h2 class="text-lg font-bold text-gray-800">
                    {{ $isLinked ? 'تغییر حساب ' . $label : 'فعال‌سازی اعلان‌ها در ' . $label }}
                </h2>
            </div>

            @if (!$isLinked)
                <p class="text-sm text-gray-500 leading-loose mb-5">
                    بعد از اتصال، اعلان‌های سایت (مثل پاسخ به نظرهای شما) در {{ $label }} برایتان ارسال می‌شود.
                </p>
            @endif

            <div aria-live="polite">

                {{-- ۱) در حال ساخت لینک --}}
                <div data-panel="loading" class="flex flex-col items-center gap-3 py-10 justify-center text-gray-500">
                    <i class="fa fa-spinner fa-spin text-2xl text-emerald-600" aria-hidden="true"></i>
                    <span class="text-sm">در حال ساخت لینک اتصال...</span>
                </div>

                {{-- ۲) لینک آماده --}}
                <div data-panel="ready" class="hidden space-y-4">

                    <div class="border border-gray-100 bg-gray-50/70 rounded-2xl p-4">
                        <div class="flex items-center gap-2 mb-2">
                            <span
                                class="w-6 h-6 rounded-full bg-emerald-600 text-white text-xs font-bold flex items-center justify-center"
                                aria-hidden="true">۱</span>
                            <h3 class="font-bold text-sm text-gray-800">روش اول: ورود مستقیم به ربات</h3>
                        </div>
                        <p class="text-sm text-gray-600 leading-loose mb-3">
                            روی دکمه‌ی زیر بزنید، وارد ربات {{ $label }} شوید و دکمه‌ی Start (شروع) را بزنید.
                        </p>
                        <a data-bot-link href="#" target="_blank" rel="noopener noreferrer"
                            class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-6 py-2.5 rounded-xl text-sm font-medium text-white shadow-sm transition {{ $isTelegram ? 'bg-sky-500 hover:bg-sky-600 shadow-sky-500/20' : 'bg-green-600 hover:bg-green-700 shadow-green-600/20' }}">
                            ورود به ربات {{ $label }}
                            <i class="fa fa-arrow-up-right-from-square text-xs" aria-hidden="true"></i>
                        </a>
                    </div>

                    <div class="border border-gray-100 bg-gray-50/70 rounded-2xl p-4">
                        <div class="flex items-center gap-2 mb-2">
                            <span
                                class="w-6 h-6 rounded-full bg-emerald-600 text-white text-xs font-bold flex items-center justify-center"
                                aria-hidden="true">۲</span>
                            <h3 class="font-bold text-sm text-gray-800">روش دوم: کپی لینک اتصال</h3>
                        </div>
                        <p class="text-sm text-gray-600 leading-loose mb-3">
                            @if ($isTelegram)
                                اگر دکمه‌ی بالا باز نشد (مثلاً به‌خاطر فیلترینگ)، لینک زیر را کپی کنید، وارد تلگرام شوید و آن را
                                در
                                Saved Messages (پیام‌های ذخیره‌شده) خودتان ارسال کنید. سپس روی لینک کلیک کنید و در ربات دکمه‌ی
                                Start را بزنید.
                            @else
                                اگر دکمه‌ی بالا باز نشد، لینک زیر را کپی کنید، داخل برنامه‌ی بله برای خودتان (یا در یک چت
                                دلخواه) ارسال کنید.
                                سپس روی لینک بزنید و در ربات دکمه‌ی Start (شروع) را بزنید.
                            @endif
                        </p>

                        <div class="flex flex-col sm:flex-row gap-2">
                            <input type="text" readonly dir="ltr" data-link-input aria-label="لینک اتصال {{ $label }}"
                                class="min-w-0 flex-1 border border-gray-200 rounded-xl px-3 py-2.5 bg-white text-xs text-left text-gray-600 focus:outline-none focus:border-emerald-400 focus:ring-2 focus:ring-emerald-500/20 transition">
                            <button type="button" data-copy-btn
                                class="shrink-0 inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl bg-white border border-gray-200 text-sm text-gray-700 hover:bg-gray-50 hover:border-gray-300 transition cursor-pointer">
                                <i class="fa fa-copy" aria-hidden="true"></i>
                                <span data-copy-label>کپی لینک</span>
                            </button>
                        </div>
                    </div>

                    <p class="flex items-start gap-2 text-xs text-gray-400 leading-relaxed">
                        <i class="fa fa-shield-halved mt-0.5" aria-hidden="true"></i>
                        <span>
                            این لینک {{ $linkTtl }} دقیقه معتبر است، فقط یک‌بار کار می‌کند و مخصوص حساب شماست؛ آن را برای
                            کسی
                            نفرستید.
                            تا پایان اعتبار، با باز و بسته کردن این پنجره همین لینک نمایش داده می‌شود.
                        </span>
                    </p>
                </div>

                {{-- ۳) خطا --}}
                <div data-panel="error" class="hidden text-center py-8">
                    <span aria-hidden="true"
                        class="mx-auto w-16 h-16 rounded-full bg-red-50 text-red-500 flex items-center justify-center text-2xl">
                        <i class="fa fa-triangle-exclamation"></i>
                    </span>
                    <p data-error-text class="mt-4 text-sm text-red-700 leading-relaxed"></p>
                    <button type="button" data-action="retry"
                        class="mt-5 inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-medium hover:bg-emerald-700 transition cursor-pointer">
                        <i class="fa fa-rotate-right text-xs" aria-hidden="true"></i>
                        تلاش دوباره
                    </button>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-gray-100 flex">
                <button type="button" onclick="closeModal('messenger-{{ $key }}')"
                    class="px-5 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium cursor-pointer transition">
                    بستن
                </button>
            </div>
        </div>
    </x-modal>
@endif
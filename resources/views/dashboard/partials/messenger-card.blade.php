{{-- کارت یک پیام‌رسان (تلگرام/بله). ورودی: $messenger از MessengerLinkService::overview --}}
@php
    $provider = $messenger['provider'];
    $key = $provider->value;
    $label = $provider->label();
    $isLinked = $messenger['linked'];
    $isTelegram = $key === 'telegram';
@endphp

<section aria-labelledby="messenger-{{ $key }}-title" data-messenger-card="{{ $key }}"
    class="bg-white border border-gray-100 shadow-sm rounded-2xl p-5 flex flex-col gap-4">

    <div class="flex items-center gap-3">
        <span aria-hidden="true"
            class="w-12 h-12 shrink-0 rounded-2xl flex items-center justify-center text-white shadow-sm {{ $isTelegram ? 'bg-gradient-to-br from-sky-400 to-sky-600 text-2xl shadow-sky-500/30' : 'bg-gradient-to-br from-green-500 to-green-700 text-sm font-black shadow-green-600/30' }}">
            @if ($isTelegram)
                <i class="fab fa-telegram-plane"></i>
            @else
                بله
            @endif
        </span>

        <div class="min-w-0 flex-1">
            <h2 id="messenger-{{ $key }}-title" class="font-bold text-gray-800">{{ $label }}</h2>
            <div class="mt-1">
                @if ($isLinked)
                    <span
                        class="inline-flex items-center gap-1.5 text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100 rounded-full px-2.5 py-0.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                        متصل شده
                    </span>
                @else
                    <span
                        class="inline-flex items-center gap-1.5 text-xs font-medium bg-gray-50 text-gray-500 ring-1 ring-gray-200 rounded-full px-2.5 py-0.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400" aria-hidden="true"></span>
                        متصل نشده
                    </span>
                @endif
            </div>
        </div>
    </div>

    <p class="text-sm text-gray-600 leading-loose break-words">
        @if ($isLinked)
            اعلان‌ها به
            @if (filled($messenger['username']))
                حساب <span dir="ltr" class="font-semibold text-gray-800">{{ '@' . $messenger['username'] }}</span>
            @else
                حساب متصل‌شده‌ی شما
            @endif
            ارسال می‌شود.
            @if ($messenger['linked_at'])
                <span class="mt-1 flex items-center gap-1.5 text-xs text-gray-400">
                    <i class="fa fa-calendar" aria-hidden="true"></i>
                    تاریخ اتصال: {{ jdate($messenger['linked_at'])->format('Y/m/d') }}
                </span>
            @endif
        @else
            برای دریافت اعلان‌ها در {{ $label }}، حساب خود را متصل کنید.
        @endif
    </p>

    @if (!$messenger['configured'])
        <p
            class="mt-auto flex items-start gap-2 text-xs text-gray-500 bg-gray-50 border border-gray-100 rounded-xl px-3 py-2.5 leading-relaxed">
            <i class="fa fa-circle-info mt-0.5 text-gray-400" aria-hidden="true"></i>
            <span>اتصال {{ $label }} فعلاً در دسترس نیست. بعداً دوباره سر بزنید.</span>
        </p>
    @else
        <button type="button" data-messenger-open="{{ $key }}"
            class="mt-auto w-full sm:w-fit inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl text-sm font-medium transition cursor-pointer
                    {{ $isLinked ? 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 hover:border-gray-300' : 'bg-emerald-600 text-white hover:bg-emerald-700 shadow-sm shadow-emerald-600/20' }}">
            <i class="fa {{ $isLinked ? 'fa-arrows-rotate' : 'fa-link' }} text-xs" aria-hidden="true"></i>
            {{ $isLinked ? 'تغییر حساب' : 'فعال‌سازی' }}
        </button>
    @endif
</section>
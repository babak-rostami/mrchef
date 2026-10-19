@extends('layouts.app')

@section('title', 'درباره ما | بهنام رستمی')
@section('meta_description', 'آشنایی با بهنام رستمی و داستان تولد مسترچف')

@section('content')

    <x-partials.breadcrumb panel="user" page="درباره ما" />

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-16 space-y-10 sm:space-y-12">

        <article>

            {{--
            هدر شاخص بالای صفحه:
            - پس‌زمینه سفید با سایه ملایم
            - هاله سبز بسیار کمرنگ با تغییر نرم در هاور
            --}}
            <header
                class="group relative w-full rounded-3xl overflow-hidden bg-white border border-stone-200/80 shadow-[0_4px_24px_-4px_rgba(0,0,0,0.05)] hover:shadow-[0_16px_36px_-6px_rgba(5,150,105,0.12)] hover:border-emerald-200/90 transition-all duration-300 ease-out mb-10">

                {{-- هاله‌های نوری سبز بسیار کمرنگ در پس‌زمینه که در هاور کمی شاداب‌تر می‌شوند --}}
                <div class="absolute -top-20 -right-20 w-80 h-80 bg-emerald-100/40 rounded-full blur-3xl pointer-events-none group-hover:bg-emerald-200/50 transition-all duration-500"
                    aria-hidden="true"></div>
                <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-emerald-50/60 rounded-full blur-3xl pointer-events-none group-hover:bg-emerald-100/60 transition-all duration-500"
                    aria-hidden="true"></div>

                <div class="relative z-10 py-12 sm:py-16 px-6 sm:px-12 text-center">
                    <div
                        class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200/70 mb-4 shadow-2xs group-hover:bg-emerald-100/80 transition-colors">
                        <span>🌿</span>
                        <span>داستان من</span>
                    </div>

                    <h1
                        class="text-3xl sm:text-4xl md:text-5xl font-black text-stone-900 tracking-tight leading-tight mb-4 group-hover:text-emerald-950 transition-colors flex items-center justify-center gap-2">
                        <span>درباره ما | بهنام رستمی</span>
                        <span class="text-emerald-600 text-2xl select-none" aria-hidden="true">✦</span>
                    </h1>

                    <p class="text-base sm:text-lg max-w-2xl mx-auto text-stone-600 leading-relaxed font-normal">
                        آشپزی با بهنام؛ همراه شما برای خلق لحظه‌های خوشمزه و غذاهایی اصیل، ساده و بی‌نقص در خانه.
                    </p>
                </div>
            </header>

            {{-- بخش داستان و رسالت ما --}}
            <section aria-labelledby="about-story-title"
                class="bg-white rounded-3xl p-6 sm:p-10 border border-stone-100 shadow-[0_4px_24px_-4px_rgba(0,0,0,0.04)] mb-10">

                <div class="flex items-center gap-3 mb-6">
                    <div
                        class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold text-2xl border border-emerald-100/80 shadow-2xs">
                        🍳
                    </div>
                    <div>
                        <h2 id="about-story-title" class="text-2xl font-black text-stone-900 tracking-tight">
                            داستان تولد Mrchef
                        </h2>
                        <p class="text-xs sm:text-sm text-stone-600">آشپزی آسان، اصولی و لذت‌بخش برای همه</p>
                    </div>
                </div>

                <div class="space-y-4 text-stone-700 leading-loose text-sm sm:text-base text-justify sm:text-right">
                    <p>
                        <strong class="text-emerald-800 font-bold">Mrchef</strong> از دل یک باور ساده اما عمیق متولد شد:
                        «غذای خوشمزه و باکیفیت هرگز نباید پیچیده و دور از دسترس باشد.» در دنیایی که بسیاری از آموزش‌های
                        آشپزی یا زیادی دشوارند یا نکات کلیدی را از قلم می‌اندازند، ما تصمیم گرفتیم بستری شفاف، صمیمی و قابل
                        اعتماد برای عاشقان آشپزی خانگی بسازیم.
                    </p>
                    <p>
                        من <strong>بهنام رستمی</strong> هستم. در تمام این سال‌ها همراه با شما در آشپزخانه بوده‌ام و دیده‌ام
                        که چطور یک پیمانه اشتباه یا ۵ دقیقه ندانستن زمان دم کشیدن، می‌تواند زحمات چندین ساعته را هدر دهد.
                        رسالت من در این سایت، پایان دادن به آزمون و خطاست؛ هر دستوری که در مسترچف منتشر می‌شود، بارها و
                        بارها تست شده، مقادیر آن دقیق به گرم و پیمانه سنجیده شده و زمان‌بندی مراحل با وسواس ثبت گردیده تا
                        شما حتی در اولین تجربه پخت، طعمی در حد بهترین رستوران‌ها خلق کنید.
                    </p>
                </div>

            </section>

            {{-- بخش شبکه‌های اجتماعی (تمام ۵ آیتم در ۱ ستون مساوی و متقارن) --}}
            <section aria-labelledby="social-channels-title"
                class="bg-white rounded-3xl p-6 sm:p-10 border border-stone-100 shadow-[0_4px_24px_-4px_rgba(0,0,0,0.04)] mb-10">

                <div class="text-center max-w-xl mx-auto mb-8">
                    <div
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/60 mb-2">
                        <span>🌐</span>
                        <span>کانال‌های رسمی ارتباطی</span>
                    </div>
                    <h2 id="social-channels-title" class="text-2xl font-black text-stone-900 tracking-tight">
                        در شبکه‌های اجتماعی همراه ما باشید
                    </h2>
                    <p class="text-xs sm:text-sm text-stone-600 mt-1">
                        ویدیوهای آموزشی مرحله‌به‌مرحله، پرسش‌وپاسخ و پشت‌صحنه رسپی‌ها را دنبال کنید
                    </p>
                </div>

                {{-- گرید متقارن که همه ۵ آیتم (شامل ایمیل) دقیقاً ۱ ستون هم‌اندازه را اشغال می‌کنند --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 sm:gap-4">

                    {{-- ۱. اینستاگرام (۱ ستون) --}}
                    <a href="https://www.instagram.com/mrchef.iran/" target="_blank" rel="noopener"
                        class="group flex items-center gap-3.5 p-3.5 sm:p-4 rounded-2xl bg-stone-50 border border-stone-200/70 hover:border-pink-300 hover:bg-white hover:shadow-md hover:shadow-pink-500/10 hover:-translate-y-0.5 transition-all duration-300">
                        <div
                            class="w-12 h-12 rounded-xl bg-gradient-to-tr from-amber-500 via-pink-500 to-purple-600 text-white flex items-center justify-center text-xl shadow-2xs group-hover:scale-105 transition-transform flex-shrink-0">
                            <i class="fab fa-instagram" aria-hidden="true"></i>
                        </div>
                        <div class="flex-1 min-w-0 text-right">
                            <span class="block text-xs text-stone-600">اینستاگرام</span>
                            <span
                                class="font-bold text-stone-900 text-sm truncate block group-hover:text-pink-600 transition-colors">@mrchef.iran</span>
                        </div>
                    </a>

                    {{-- ۲. یوتیوب (۱ ستون) --}}
                    <a href="https://www.youtube.com/@behnamrostami" target="_blank" rel="noopener"
                        class="group flex items-center gap-3.5 p-3.5 sm:p-4 rounded-2xl bg-stone-50 border border-stone-200/70 hover:border-red-300 hover:bg-white hover:shadow-md hover:shadow-red-500/10 hover:-translate-y-0.5 transition-all duration-300">
                        <div
                            class="w-12 h-12 rounded-xl bg-red-600 text-white flex items-center justify-center text-xl shadow-2xs group-hover:scale-105 transition-transform flex-shrink-0">
                            <i class="fab fa-youtube" aria-hidden="true"></i>
                        </div>
                        <div class="flex-1 min-w-0 text-right">
                            <span class="block text-xs text-stone-600">کانال یوتیوب</span>
                            <span
                                class="font-bold text-stone-900 text-sm truncate block group-hover:text-red-600 transition-colors">@behnamrostami</span>
                        </div>
                    </a>

                    {{-- ۳. آپارات (۱ ستون) --}}
                    <a href="https://www.aparat.com/mrchef.iran" target="_blank" rel="noopener"
                        class="group flex items-center gap-3.5 p-3.5 sm:p-4 rounded-2xl bg-stone-50 border border-stone-200/70 hover:border-rose-300 hover:bg-white hover:shadow-md hover:shadow-rose-500/10 hover:-translate-y-0.5 transition-all duration-300">
                        <div
                            class="w-12 h-12 rounded-xl bg-gradient-to-tr from-rose-500 to-pink-600 text-white flex items-center justify-center text-xs font-black shadow-2xs group-hover:scale-105 transition-transform flex-shrink-0">
                            آپارات
                        </div>
                        <div class="flex-1 min-w-0 text-right">
                            <span class="block text-xs text-stone-600">کانال آپارات</span>
                            <span
                                class="font-bold text-stone-900 text-sm truncate block group-hover:text-rose-600 transition-colors">mrchef.iran</span>
                        </div>
                    </a>

                    {{-- ۴. تلگرام (۱ ستون) --}}
                    <a href="https://t.me/mrchef_iran" target="_blank" rel="noopener"
                        class="group flex items-center gap-3.5 p-3.5 sm:p-4 rounded-2xl bg-stone-50 border border-stone-200/70 hover:border-sky-300 hover:bg-white hover:shadow-md hover:shadow-sky-500/10 hover:-translate-y-0.5 transition-all duration-300">
                        <div
                            class="w-12 h-12 rounded-xl bg-sky-500 text-white flex items-center justify-center text-xl shadow-2xs group-hover:scale-105 transition-transform flex-shrink-0">
                            <i class="fab fa-telegram-plane" aria-hidden="true"></i>
                        </div>
                        <div class="flex-1 min-w-0 text-right">
                            <span class="block text-xs text-stone-600">کانال تلگرام</span>
                            <span
                                class="font-bold text-stone-900 text-sm truncate block group-hover:text-sky-600 transition-colors">@mrchef_iran</span>
                        </div>
                    </a>

                    {{-- ۵. ایمیل مستقیم (دقیقاً ۱ ستون هم‌اندازه با بقیه بدون col-span اضافه) --}}
                    <a href="mailto:info@mrchef.ir"
                        class="group flex items-center gap-3.5 p-3.5 sm:p-4 rounded-2xl bg-stone-50 border border-stone-200/70 hover:border-emerald-300 hover:bg-white hover:shadow-md hover:shadow-emerald-500/10 hover:-translate-y-0.5 transition-all duration-300">
                        <div
                            class="w-12 h-12 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-xl shadow-2xs group-hover:scale-105 transition-transform flex-shrink-0">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0 text-right">
                            <span class="block text-xs text-stone-600">ایمیل مستقیم</span>
                            <span
                                class="font-bold text-stone-900 text-sm truncate block group-hover:text-emerald-700 transition-colors font-mono dir-ltr text-right">info@mrchef.ir</span>
                        </div>
                    </a>

                </div>

            </section>

            {{-- بخش CTA تماس با ما --}}
            <section aria-label="راه ارتباطی"
                class="bg-gradient-to-br from-emerald-50 via-white to-emerald-50/60 rounded-3xl p-8 sm:p-10 text-center border border-emerald-100 shadow-[0_4px_24px_-4px_rgba(5,150,105,0.06)]">
                <div
                    class="w-14 h-14 rounded-2xl bg-emerald-100 text-emerald-800 flex items-center justify-center mx-auto mb-4 text-2xl shadow-2xs">
                    💬
                </div>
                <h2 class="text-xl sm:text-2xl font-black text-stone-900 mb-2">
                    سوال، نظر یا پیشنهادی دارید؟
                </h2>
                <p class="text-stone-600 text-sm sm:text-base max-w-lg mx-auto mb-6 leading-relaxed">
                    دیدگاه‌ها و تجربیات آشپزی شما باارزش‌ترین دارایی مسترچف است. با اشتیاق منتظر شنیدن پیام‌های گرم شما
                    هستیم.
                </p>
                <a href="{{ route('contact.show') }}"
                    class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm sm:text-base font-bold px-7 py-3.5 rounded-2xl shadow-md shadow-emerald-600/20 hover:shadow-lg hover:shadow-emerald-600/30 hover:-translate-y-0.5 transition-all duration-300">
                    <span>تماس با ما</span>
                    <svg class="w-4 h-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </section>

        </article>

    </div>

@endsection

@push('schema')
    <x-schema-tag :data="$aboutSchema" />
@endpush
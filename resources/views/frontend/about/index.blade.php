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

                <div class="flex items-center gap-3 mb-7">
                    <div
                        class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-2xl border border-emerald-100/80 flex-shrink-0">
                        👋
                    </div>

                    <div>
                        <h2 id="about-story-title" class="text-2xl sm:text-3xl font-black text-stone-900 tracking-tight">
                            سلام، من بهنام رستمی هستم!
                        </h2>
                        <p class="text-sm text-stone-500 mt-1">
                            از مهندسی تا دنیای غذا و قصه‌های خوشمزه
                        </p>
                    </div>
                </div>

                <div class="space-y-5 text-sm sm:text-base text-stone-700 leading-8 text-justify sm:text-right">

                    <p>
                        نه سرآشپز به دنیا اومدم، نه از اول قرار بود کارم آشپزی باشه!
                        من متولد تهرانم، ولی از بچگی توی رشت بزرگ شدم؛ شهری که غذا و آشپزی
                        بخش جدانشدنی فرهنگ و زندگی مردمن.
                    </p>

                    <p>
                        از همون سال‌های نوجوانی عاشق نوشتن و قصه گفتن بودم. بعدها مهندسی خوندم،
                        اما مسیر زندگی من رو به دنیای دیگه‌ای برد؛ دنیای غذا، آشپزی و روایت
                        داستان‌هایی که پشت هر غذا پنهون شده.
                    </p>

                    <div class="border-r-4 border-emerald-500 pr-4 py-1 my-6">
                        <p class="font-semibold text-stone-800 leading-8">
                            برای من آشپزی فقط ترکیب چند تا ماده‌ی غذایی و درست کردن یه غذای
                            خوشمزه نیست. هر غذا یه قصه داره؛ از شهری که توش متولد شده تا
                            آدم‌هایی که نسل به نسل درستش کردن.
                        </p>
                    </div>

                    <p>
                        توی این سال‌ها سعی کردم با تولید ویدیوهای آشپزی، هم دستور غذاهای
                        خوشمزه و کاربردی رو آموزش بدم و هم سراغ غذاهای اصیل ایرانی،
                        به‌خصوص غذاهای محلی و کمتر شناخته‌شده برم تا سهم کوچیکی توی زنده
                        نگه داشتن این بخش از فرهنگ غذایی‌مون داشته باشم.
                    </p>

                    <p>
                        این وب‌سایت رو هم راه انداختم تا بتونم دستور پخت‌ها، تجربه‌ها،
                        نکته‌های آشپزی و چیزهایی رو که توی این مسیر یاد گرفتم، یه جا و
                        با جزئیات بیشتری باهاتون به اشتراک بذارم.
                    </p>

                </div>

                <div class="mt-8 pt-5 border-t border-stone-100 flex items-center gap-2 text-emerald-800">
                    <span class="text-xl">❤️</span>
                    <p class="text-sm sm:text-base font-bold">
                        خوشحالم که اینجایین؛ امیدوارم کنار هم غذاهای خوشمزه‌ی زیادی درست کنیم!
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
                    <a href="https://www.instagram.com/mrchef.iran" target="_blank" rel="noopener"
                        class="group flex items-center gap-3.5 p-3.5 sm:p-4 rounded-2xl bg-stone-50 border border-stone-200/70 hover:border-pink-300 hover:bg-white hover:shadow-md hover:shadow-pink-500/10 hover:-translate-y-0.5 transition-all duration-300">
                        <div
                            class="w-12 h-12 rounded-xl bg-gradient-to-tr from-amber-500 via-pink-500 to-purple-600 text-white flex items-center justify-center text-xl shadow-2xs group-hover:scale-105 transition-transform flex-shrink-0">
                            <i class="fab fa-instagram" aria-hidden="true"></i>
                        </div>
                        <div class="flex-1 min-w-0 text-right">
                            <span class="block text-xs text-stone-600">اینستاگرام رسمی</span>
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
                            <span class="block text-xs text-stone-600">کانال ویدیویی یوتیوب</span>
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
                            <span class="block text-xs text-stone-600">کانال رسمی آپارات</span>
                            <span
                                class="font-bold text-stone-900 text-sm truncate block group-hover:text-rose-600 transition-colors">mrchef.iran</span>
                        </div>
                    </a>

                    {{-- ۴. تلگرام (۱ ستون) --}}
                    <a href="https://t.me/+gEZQxY3d25UzYmY0" target="_blank" rel="noopener"
                        class="group flex items-center gap-3.5 p-3.5 sm:p-4 rounded-2xl bg-stone-50 border border-stone-200/70 hover:border-sky-300 hover:bg-white hover:shadow-md hover:shadow-sky-500/10 hover:-translate-y-0.5 transition-all duration-300">
                        <div
                            class="w-12 h-12 rounded-xl bg-sky-500 text-white flex items-center justify-center text-xl shadow-2xs group-hover:scale-105 transition-transform flex-shrink-0">
                            <i class="fab fa-telegram-plane" aria-hidden="true"></i>
                        </div>
                        <div class="flex-1 min-w-0 text-right">
                            <span class="block text-xs text-stone-600">کانال اطلاع‌رسانی تلگرام</span>
                            <span
                                class="font-bold text-stone-900 text-sm truncate block group-hover:text-sky-600 transition-colors">بهنام
                                رستمی</span>
                        </div>
                    </a>

                    {{-- ۵. ایمیل مستقیم (۱ ستون) --}}
                    <a href="mailto:mrchefads@gmail.com"
                        class="group flex items-center gap-3.5 p-3.5 sm:p-4 rounded-2xl bg-stone-50 border border-stone-200/70 hover:border-emerald-300 hover:bg-white hover:shadow-md hover:shadow-emerald-500/10 hover:-translate-y-0.5 transition-all duration-300">
                        <div
                            class="w-12 h-12 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-xl shadow-2xs group-hover:scale-105 transition-transform flex-shrink-0">
                            <i class="fa fa-envelope" aria-hidden="true"></i>
                        </div>
                        <div class="flex-1 min-w-0 text-right">
                            <span class="block text-xs text-stone-600">پست الکترونیکی</span>
                            <span
                                class="font-bold text-stone-900 text-sm truncate block group-hover:text-emerald-700 transition-colors font-mono dir-ltr text-right">mrchefads@gmail.com</span>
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
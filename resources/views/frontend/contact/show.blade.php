@extends('layouts.app')

@section('title', 'تماس با ما | بهنام رستمی')
@section('meta_description', 'سوال، پیشنهاد یا انتقادی دارید؟ از طریق فرم پیام مستقیم یا شبکه‌های اجتماعی با تیم مسترچف در ارتباط باشید.')

@section('content')

    <x-partials.breadcrumb panel="user" page="تماس با ما" />

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-16 space-y-8">

        {{--
        هدر شاخص بالای صفحه تماس:
        - زمینه سفید، سایه نرم، هاله سبز بسیار لطیف در پس‌زمینه کارت
        --}}
        <header
            class="group relative w-full rounded-3xl overflow-hidden bg-white border border-stone-200/80 shadow-[0_4px_24px_-4px_rgba(0,0,0,0.05)] hover:shadow-[0_16px_36px_-6px_rgba(5,150,105,0.12)] hover:border-emerald-200/90 transition-all duration-300 ease-out p-8 sm:p-12 text-center">

            {{-- هاله‌های نوری سبز ملایم در پس‌زمینه کارت که در هاور شاداب‌تر می‌شوند --}}
            <div class="absolute -top-20 -right-20 w-80 h-80 bg-emerald-100/40 rounded-full blur-3xl pointer-events-none group-hover:bg-emerald-200/50 transition-all duration-500"
                aria-hidden="true"></div>
            <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-emerald-50/60 rounded-full blur-3xl pointer-events-none group-hover:bg-emerald-100/60 transition-all duration-500"
                aria-hidden="true"></div>

            <div class="relative z-10 max-w-2xl mx-auto">
                <div
                    class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200/70 mb-3 shadow-2xs group-hover:bg-emerald-100/80 transition-colors">
                    <span>💬</span>
                    <span>پل ارتباطی</span>
                </div>

                <h1
                    class="text-3xl sm:text-4xl font-black text-stone-900 tracking-tight leading-tight mb-3 group-hover:text-emerald-950 transition-colors flex items-center justify-center gap-2">
                    <span>تماس با ما | بهنام رستمی</span>
                    <span class="text-emerald-600 text-2xl select-none" aria-hidden="true">✦</span>
                </h1>

                <p class="text-stone-600 text-sm sm:text-base leading-relaxed">
                    برای ارسال پیشنهاد، گزارش مشکلات فنی یا همکاری‌های تجاری، با ما در ارتباط
                    باشید.
                </p>
            </div>
        </header>

        {{-- چیدمان دو ستونه: اطلاعات تماس + فرم ارسال پیام --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            {{-- ستون فرم ارسال پیام --}}
            <section aria-labelledby="contact-form-title"
                class="lg:col-span-7 bg-white rounded-3xl p-6 sm:p-8 border border-stone-100 shadow-[0_4px_24px_-4px_rgba(0,0,0,0.04)]">

                <div class="flex items-center gap-2.5 mb-2">
                    <span
                        class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center text-sm font-bold shadow-2xs">
                        ✍️
                    </span>
                    <h2 id="contact-form-title" class="text-xl font-black text-stone-900 tracking-tight">
                        ارسال پیام مستقیم
                    </h2>
                </div>

                <p class="text-xs sm:text-sm text-stone-600 leading-relaxed mb-6">
                    متن پیام خود را بنویسید
                </p>

                <form id="contact-store-form" action="{{ route('contact.store') }}" method="POST" class="w-full space-y-6">
                    @csrf

                    {{-- هانی‌پات ضد اسپم: نامرئی برای کاربر، تله برای ربات‌ها --}}
                    <div style="position:absolute; left:-9999px; top:-9999px;" aria-hidden="true">
                        <label for="website">لطفاً این فیلد را خالی بگذارید</label>
                        <input type="text" name="website" id="website" tabindex="-1" autocomplete="off">
                    </div>

                    {{-- فیلد نام شما --}}
                    <div class="space-y-1">
                        <x-form.create.input name="name" id="name" title="نام" placeholder="مثال: علی محمدی"
                            :required="true" msg="حداقل 3 کاراکتر" :roles="['min-len' => 3, 'max-len' => 60]" />
                    </div>

                    {{-- فیلد متن پیام --}}
                    <div class="space-y-1">
                        <x-form.create.textarea name="body" id="body" title="متن پیام"
                            placeholder="سوال، پیشنهاد یا انتقادتون رو اینجا بنویسید..." :required="true"
                            msg="حداقل 10 کاراکتر" :roles="['min-len' => 10, 'max-len' => 2000]" />
                    </div>

                    {{-- دکمه ارسال پیام --}}
                    <div class="pt-2">
                        <x-form.create.submit title="ارسال پیام" />
                    </div>
                </form>

            </section>

            {{-- ستون اطلاعات تماس و ۵ کانال ارتباطی رسمی --}}
            <section aria-labelledby="contact-info-title"
                class="lg:col-span-5 bg-white rounded-3xl p-6 sm:p-8 border border-stone-100 shadow-[0_4px_24px_-4px_rgba(0,0,0,0.04)]">

                <div class="flex items-center gap-2.5 mb-2">
                    <span
                        class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center text-sm font-bold shadow-2xs">
                        ☎
                    </span>
                    <h2 id="contact-info-title" class="text-xl font-black text-stone-900 tracking-tight">
                        راه‌های ارتباط با ما
                    </h2>
                </div>

                <p class="text-xs sm:text-sm text-stone-600 leading-relaxed mb-6">
                    بهنام رستمی در شبکه های اجتماعی
                </p>

                {{-- تگ معنایی address برای اطلاعات تماس --}}
                <address class="not-italic space-y-3">

                    {{-- ۱. ایمیل مستقیم --}}
                    <a href="mailto:mrchefads@gmail.com"
                        class="group flex items-center gap-3.5 p-3 rounded-2xl bg-stone-50 border border-stone-200/70 hover:border-emerald-300 hover:bg-white hover:shadow-md hover:shadow-emerald-500/10 hover:-translate-y-0.5 transition-all duration-300">
                        <div
                            class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-base shadow-2xs group-hover:scale-105 transition-transform flex-shrink-0">
                            <i class="fa fa-envelope" aria-hidden="true"></i>
                        </div>
                        <div class="flex-1 min-w-0 text-right">
                            <span class="block text-[11px] text-stone-600">پست الکترونیکی</span>
                            <span
                                class="font-bold text-stone-900 text-xs sm:text-sm truncate block group-hover:text-emerald-700 transition-colors font-mono dir-ltr text-right">mrchefads@gmail.com</span>
                        </div>
                    </a>

                    {{-- ۲. اینستاگرام --}}
                    <a href="https://www.instagram.com/mrchef.iran" target="_blank" rel="noopener"
                        class="group flex items-center gap-3.5 p-3 rounded-2xl bg-stone-50 border border-stone-200/70 hover:border-pink-300 hover:bg-white hover:shadow-md hover:shadow-pink-500/10 hover:-translate-y-0.5 transition-all duration-300">
                        <div
                            class="w-10 h-10 rounded-xl bg-gradient-to-tr from-amber-500 via-pink-500 to-purple-600 text-white flex items-center justify-center text-base shadow-2xs group-hover:scale-105 transition-transform flex-shrink-0">
                            <i class="fab fa-instagram" aria-hidden="true"></i>
                        </div>
                        <div class="flex-1 min-w-0 text-right">
                            <span class="block text-[11px] text-stone-600">اینستاگرام رسمی</span>
                            <span
                                class="font-bold text-stone-900 text-xs sm:text-sm truncate block group-hover:text-pink-600 transition-colors">@mrchef.iran</span>
                        </div>
                    </a>

                    {{-- ۳. یوتیوب --}}
                    <a href="https://www.youtube.com/@behnamrostami" target="_blank" rel="noopener"
                        class="group flex items-center gap-3.5 p-3 rounded-2xl bg-stone-50 border border-stone-200/70 hover:border-red-300 hover:bg-white hover:shadow-md hover:shadow-red-500/10 hover:-translate-y-0.5 transition-all duration-300">
                        <div
                            class="w-10 h-10 rounded-xl bg-red-600 text-white flex items-center justify-center text-base shadow-2xs group-hover:scale-105 transition-transform flex-shrink-0">
                            <i class="fab fa-youtube" aria-hidden="true"></i>
                        </div>
                        <div class="flex-1 min-w-0 text-right">
                            <span class="block text-[11px] text-stone-600">کانال ویدیویی یوتیوب</span>
                            <span
                                class="font-bold text-stone-900 text-xs sm:text-sm truncate block group-hover:text-red-600 transition-colors">@behnamrostami</span>
                        </div>
                    </a>

                    {{-- ۴. آپارات --}}
                    <a href="https://www.aparat.com/mrchef.iran" target="_blank" rel="noopener"
                        class="group flex items-center gap-3.5 p-3 rounded-2xl bg-stone-50 border border-stone-200/70 hover:border-rose-300 hover:bg-white hover:shadow-md hover:shadow-rose-500/10 hover:-translate-y-0.5 transition-all duration-300">
                        <div
                            class="w-10 h-10 rounded-xl bg-gradient-to-tr from-rose-500 to-pink-600 text-white flex items-center justify-center text-xs font-black shadow-2xs group-hover:scale-105 transition-transform flex-shrink-0">
                            آپارات
                        </div>
                        <div class="flex-1 min-w-0 text-right">
                            <span class="block text-[11px] text-stone-600">کانال رسمی آپارات</span>
                            <span
                                class="font-bold text-stone-900 text-xs sm:text-sm truncate block group-hover:text-rose-600 transition-colors">mrchef.iran</span>
                        </div>
                    </a>

                    {{-- ۵. تلگرام --}}
                    <a href="https://t.me/+gEZQxY3d25UzYmY0" target="_blank" rel="noopener"
                        class="group flex items-center gap-3.5 p-3 rounded-2xl bg-stone-50 border border-stone-200/70 hover:border-sky-300 hover:bg-white hover:shadow-md hover:shadow-sky-500/10 hover:-translate-y-0.5 transition-all duration-300">
                        <div
                            class="w-10 h-10 rounded-xl bg-sky-500 text-white flex items-center justify-center text-base shadow-2xs group-hover:scale-105 transition-transform flex-shrink-0">
                            <i class="fab fa-telegram-plane" aria-hidden="true"></i>
                        </div>
                        <div class="flex-1 min-w-0 text-right">
                            <span class="block text-[11px] text-stone-600">کانال اطلاع‌رسانی تلگرام</span>
                            <span
                                class="font-bold text-stone-900 text-xs sm:text-sm truncate block group-hover:text-sky-600 transition-colors">بهنام
                                رستمی</span>
                        </div>
                    </a>

                </address>

            </section>

        </div>

    </div>

@endsection

@push('scripts')
    @vite(['resources/js/contact/create.js'])
@endpush

@push('schema')
    <x-schema-tag :data="$contactSchema" />
@endpush
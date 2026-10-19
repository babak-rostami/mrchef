@extends('layouts.app')

{{-- قبلاً title/description هر دسته‌بندی دقیقاً یکی بود (محتوای تکراری، بد برای سئو)
الان هر دسته‌بندی عنوان و توضیح اختصاصی خودش رو داره --}}
@section('title', isset($category) ? $category->title : 'طرز تهیه')
@section(
    'meta_description',
    isset($category)
    ? $category->description
    : 'طرز تهیه انواع غذای خوشمزه، ساده و مرحله به مرحله'
)

@push('styles')
    @vite(['resources/css/frontend/recipe/index.css'])
@endpush

@section('content')

    @if (isset($category))
        <x-partials.breadcrumb panel="user" page="{{ $category->name }}" :parents="[['url' => route('recipes.index'), 'title' => 'طرز تهیه']]" />
    @else
        <x-partials.breadcrumb panel="user" page="طرز تهیه" />
    @endif

    <!-- container -->
    <div class="px-3 md:p-0 md:mx-8 lg:mx-44">

        {{-- category slider --}}
        <x-category.category-slider :categories="$categories" route="recipes.index" />

        {{--
        بررسی وجود تصویر اختصاصی دسته‌بندی:
        - اگر hasImage() برقرار بود: نمایش کارت دو ستونه مدرن (راست عکس، چپ متن / موبایل: بالا عکس، زیر متن)
        - در غیر این صورت: حفظ ساختار پیش‌فرض با تصویر recipe-index.jpg
        --}}
        @if (isset($category) && $category->hasImage())
            <section aria-labelledby="recipes-hero-title"
                class="group relative w-full rounded-3xl overflow-hidden bg-white border border-stone-200/80 shadow-[0_4px_24px_-4px_rgba(0,0,0,0.05)] hover:shadow-[0_16px_36px_-6px_rgba(5,150,105,0.12)] hover:border-emerald-200/90 transition-all duration-300 ease-out p-6 sm:p-8 lg:p-10 mb-8 flex flex-col md:flex-row items-center gap-6 lg:gap-10">

                {{-- هاله نوری سبز بسیار ملایم در پس‌زمینه کارت --}}
                <div class="absolute -top-20 -right-20 w-80 h-80 bg-emerald-100/40 rounded-full blur-3xl pointer-events-none group-hover:bg-emerald-200/50 transition-all duration-500"
                    aria-hidden="true"></div>

                {{-- ستون عکس: در موبایل بالا، در کامپیوتر سمت راست --}}
                <div class="w-full md:w-72 lg:w-80 xl:w-96 flex-shrink-0">
                    <div
                        class="relative w-full aspect-square rounded-2xl sm:rounded-3xl overflow-hidden bg-stone-50 border border-stone-100 p-3 sm:p-4 flex items-center justify-center">
                        <img src="{{ $category->image_url }}" alt="{{ $category->title ?? $category->name }}"
                            class="w-full h-full object-contain drop-shadow-xs group-hover:scale-105 transition-transform duration-500 ease-out"
                            loading="lazy">
                    </div>
                </div>

                {{-- ستون متن: در موبایل پایین، در کامپیوتر سمت چپ --}}
                <div class="flex-1 text-center md:text-right flex flex-col justify-center items-center md:items-start z-10">

                    <h1 id="recipes-hero-title"
                        class="text-2xl sm:text-3xl md:text-4xl font-black text-stone-900 tracking-tight leading-snug mb-3 group-hover:text-emerald-950 transition-colors">
                        {{ $category->title ?? $category->name }}
                    </h1>

                    <p class="text-stone-600 text-sm sm:text-base leading-relaxed max-w-2xl">
                        {{ $category->description ?? 'گلچینی از خوش‌طعم‌ترین و جدیدترین دستورپخت‌های این دسته‌بندی' }}
                    </p>
                </div>
            </section>
        @else
            {{-- ساختار پیش‌فرض با تصویر هدر عمومی برای زمانی که عکس اختصاصی وجود ندارد --}}
            <section aria-labelledby="recipes-hero-title" class="relative w-full rounded-3xl overflow-hidden mb-8 shadow-md">
                <div class="absolute inset-0">
                    <img src="{{ config('images.ftp_path') . '/files/images/recipe-index.jpg' }}"
                        class="w-full h-full object-cover"
                        alt="{{ isset($category) ? $category->title : 'امروز غذا چی بپزم؟' }}">
                    <div class="absolute inset-0 bg-gradient-to-t md:bg-gradient-to-r from-black/80 via-black/50 to-black/35">
                    </div>
                </div>
                <div
                    class="relative z-10 w-full py-24 sm:py-32 px-6 sm:px-10 flex flex-col items-center md:items-start text-white">
                    <h1 id="recipes-hero-title"
                        class="text-3xl sm:text-4xl md:text-5xl lg:text-6xl drop-shadow-md font-black mb-4 text-center md:text-right tracking-tight">
                        {{ isset($category) ? $category->title : 'امروز غذا چی بپزم؟' }}
                    </h1>
                    <p
                        class="text-base sm:text-lg md:text-xl max-w-2xl opacity-95 text-center md:text-right leading-relaxed font-light drop-shadow-xs">
                        {{ isset($category) && !empty($category->description) ? $category->description : 'از بین این غذاهای خوشمزه انتخاب کن' }}
                    </p>
                </div>
            </section>
        @endif


        @if ($recipes->count() == 0)

            {{-- بخش وضعیت خالی: رسپی‌های جدید تو راهه با طراحی شیک و متناسب --}}
            <div
                class="group relative bg-white rounded-3xl p-8 sm:p-12 text-center border border-stone-200/80 shadow-[0_4px_24px_-4px_rgba(0,0,0,0.05)] hover:shadow-[0_16px_36px_-6px_rgba(5,150,105,0.12)] hover:border-emerald-200/90 transition-all duration-300 max-w-md mx-auto my-10 overflow-hidden">

                {{-- هاله نوری در پس‌زمینه --}}
                <div
                    class="absolute -top-16 -right-16 w-56 h-56 bg-emerald-100/40 rounded-full blur-3xl pointer-events-none group-hover:bg-emerald-200/50 transition-all duration-500">
                </div>

                {{-- پرتره بهنام با کادر گرد و ترنزیشن نرم --}}
                <div
                    class="w-36 h-36 sm:w-40 sm:h-40 rounded-full p-1.5 bg-gradient-to-tr from-emerald-500 to-teal-400 shadow-md shadow-emerald-600/15 mb-4 group-hover:scale-105 group-hover:-translate-y-1 transition-all duration-300 mx-auto cursor-pointer">
                    <img src="{{ config('images.ftp_path') . '/files/images/behnam.jpg' }}"
                        class="w-full h-full object-cover rounded-full" alt="آشپزخونه بهنام">
                </div>

                <div
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200/60 mb-2 shadow-2xs">
                    <span>⏳</span>
                    <span>در حال پخت‌وپز و آماده‌سازی</span>
                </div>

                <h3 class="text-2xl font-black text-stone-900 tracking-tight mb-2">
                    رسپی‌های جدید تو راهه!
                </h3>

                <p class="text-stone-600 text-sm leading-relaxed max-w-xs mx-auto mb-6">
                    بهنام در حال ضبط ویدیو و آماده‌سازی دستورهای این بخش است؛ تا آماده شدن، به سایر دسته‌بندی‌ها سر بزنید!
                </p>

                <a href="{{ route('recipes.index') }}"
                    class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm px-6 py-3 rounded-2xl shadow-md shadow-emerald-600/20 hover:shadow-lg transition-all duration-300">
                    <span>مشاهده سایر دسته‌بندی‌ها</span>
                    <svg class="w-4 h-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>
        @else
            <section aria-label="{{ isset($category) ? $category->title : 'طرز تهیه' }}">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($recipes as $recipe)
                        <x-recipes.single-recipe-index class="mb-8" :recipe="$recipe" />
                    @endforeach
                </div>
            </section>
        @endif

    </div>

@endsection

@push('scripts')
    @vite(['resources/js/frontend/recipe/index.js'])
@endpush

@if (!empty($recipesSchema))
    @push('schema')
        <x-schema-tag :data="$recipesSchema" />
    @endpush
@endif
@extends('layouts.app')

@section('title', 'Mrchef | رسپی و دستور پخت غذای خانگی')
@section('meta_description', 'رسپی و دستور پخت غذای خانگی، قدم‌به‌قدم و با مواد اولیه مشخص. هر هفته رسپی‌های تازه از Mrchef.')

@push('styles')
    @vite(['resources/css/page/home.css'])
@endpush

@section('content')

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44">

        {{-- category slider --}}
        <x-category.category-slider :categories="$categories" route="recipes.index" />


        {{-- رسپی پیشنهادی --}}
        <x-recipes.single-recipe-horizontal :recipe="$sigleRecipe" />

        {{-- بنر بالای صفحه --}}
        <section aria-labelledby="home-hero-title" class="relative w-full rounded-3xl overflow-hidden">
            <div class="absolute inset-0">
                <img src="{{ config('images.ftp_path') . '/files/images/bigloveroast.jpg' }}"
                    class="w-full h-full object-cover" alt="آشپزی با بهنام رستمی">
                <div class="absolute inset-0 bg-black/60"></div> <!-- لایه تاریک روی عکس -->
            </div>
            <div class="relative z-10 w-full py-14 px-8 flex flex-col items-center md:items-start text-white">
                {{-- h1 صفحه اصلی، قبلاً h2 بود و اصلاً h1 توی این صفحه نبود --}}
                <h1 id="home-hero-title"
                    class="text-3xl md:text-5xl drop-shadow-2xl font-black mb-4 text-center md:text-right">
                    بهشت زیر دست آشپزهاست و بس
                </h1>
                <p class="text-lg md:text-xl max-w-2xl opacity-95 mb-8 text-center md:text-right leading-relaxed">
                    با ساده‌ترین مواد، خوشمزه‌ترین خاطره‌ها رو بسازید.
                </p>
                <a href="{{ route('recipes.index') }}"
                    class="group flex items-center gap-2 bg-white text-green-700 px-4 py-4 rounded-3xl hover:bg-green-800 hover:text-white">
                    <span class="text-bounce">امروز چی بپزم؟</span>
                    <img class="bg-green-900 rounded-2xl p-1 icon-shake"
                        src="{{ config('images.ftp_path') . '/files/icon/arrow-left-24.png' }}" alt="" aria-hidden="true">
                </a>
            </div>
        </section>


        {{-- recipes slider --}}
        <section aria-labelledby="weekly-recipes-title" class="mt-8">
            <header class="mb-2">
                <h2 id="weekly-recipes-title"
                    class="flex items-center gap-2 text-2xl font-black tracking-tight text-stone-900 sm:text-3xl">
                    رسپی‌های این هفته
                    <span class="select-none text-lg text-amber-500" aria-hidden="true">✦</span>
                </h2>

                <p class="mt-1 text-sm text-stone-500 sm:text-base">
                    جدیدترین دستورپخت‌های منتشر شده
                </p>
            </header>

            <ul class="bslider py-4" id="recipe-slider">
                @foreach ($recipes as $recipe)
                    <li class="bslider-item recipe-slider-item cursor-pointer ml-6 sm:ml-7 flex-shrink-0 group">
                        <article class="h-full">
                            <a href="{{ route('recipes.show', $recipe->slug) }}"
                                class="block w-60 sm:w-64 bg-white rounded-3xl p-3 sm:p-3.5 border border-stone-100 shadow-[0_4px_20px_-4px_rgba(0,0,0,0.05)] hover:shadow-[0_14px_30px_-6px_rgba(180,83,9,0.14)] hover:border-amber-200/80 hover:-translate-y-1.5 transition-all duration-300 ease-out focus:outline-none">

                                <div
                                    class="relative w-full aspect-square rounded-2xl overflow-hidden bg-stone-50 border border-stone-100 p-2.5 flex items-center justify-center">
                                    <img class="w-full h-full object-contain drop-shadow-xs group-hover:scale-105 transition-transform duration-500 ease-out"
                                        src="https://dl.becharkh.com/chef_files/files/icon/default-recipe.jpg"
                                        alt="consequatur aut qui voluptas quasi" loading="lazy">
                                </div>


                                <div class="flex flex-1 flex-col">
                                    <h3
                                        class="line-clamp-2 whitespace-pre-line break-words font-bold leading-[21px] text-stone-800 transition-colors duration-300 group-hover:text-amber-700">
                                        {{ $recipe->display_title ?? $recipe->title }}
                                    </h3>

                                    @if (filled($recipe->display_body))
                                        <p
                                            class="mt-2 line-clamp-2 whitespace-pre-line break-words text-xs leading-[18px] text-stone-500 transition-colors duration-300 group-hover:text-stone-700 sm:text-sm">
                                            {{ $recipe->display_body }}
                                        </p>
                                    @endif

                                    <div class="mt-4 flex items-center justify-between border-t border-stone-100 pt-3">
                                        <span
                                            class="text-xs font-semibold text-amber-700 transition-colors duration-300 group-hover:text-amber-800">
                                            مشاهده رسپی
                                        </span>

                                        <svg class="h-4 w-4 shrink-0 text-amber-700 transition-transform duration-300 group-hover:-translate-x-0.5 group-hover:text-amber-800 rtl:rotate-180"
                                            xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                            stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6" />
                                        </svg>
                                    </div>
                                </div>

                            </a>
                        </article>
                    </li>
                @endforeach
            </ul>
        </section>



        {{-- about site mrchef --}}
        <section aria-label="معرفی Mrchef" class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-10">
            <img src="{{ config('images.ftp_path') . '/files/images/behnam.jpg' }}" alt="آشپزخونه بهنام"
                class="w-full object-contain rounded-2xl
                                                                                                                                                        hover:scale-95 duration-300">
            <div
                class="flex flex-col justify-center bg-gray-100 rounded-2xl
                                                                                                                                                        p-8 hover:scale-95 duration-300">
                {{-- قبلاً span بود، برای درست بودن ساختار سرتیتر h2 شد --}}
                <h2
                    class="font-extrabold text-gray-600 text-center
                                                                                                                                                            text-4xl">
                    آشپزخونه
                    بهنام
                </h2>
                <p
                    class="text-gray-700 leading-relaxed whitespace-pre-line
                                                                                                                                                            text-center">
                    آشپزی می‌تونه ساده و لذت‌بخش باشه
                    حتی با محدودترین مواد اولیه
                    هر کسی می‌تونه با کمی خلاقیت و عشق توی آشپزخونه معجزه کنه
                </p>
                <a href="{{ route('about') }}" class="mt-4 text-emerald-700 font-bold hover:underline mx-auto">
                    بیشتر بدونید ←
                </a>
            </div>
        </section>

    </div>
@endsection

@push('scripts')
    @vite(['resources/js/page/home.js'])
@endpush
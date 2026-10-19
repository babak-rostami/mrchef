@props(['recipe'])

@if ($recipe)
    {{--
    ======================================================================
    کارت تکی رسپی در گرید صفحات دسته‌بندی و آرشیو رسپی‌ها
    (منطبق بر ساختار، تایپوگرافی و افکت‌های هاور کارت‌های صفحه اول)
    ======================================================================
    --}}
    <article class="mb-4 mx-1">
        <a href="{{ route('recipes.show', $recipe->slug) }}"
            class="flex flex-col h-full w-full bg-white rounded-3xl p-3 sm:p-3.5 border border-stone-100 shadow-[0_4px_20px_-4px_rgba(0,0,0,0.05)] hover:shadow-[0_14px_30px_-6px_rgba(180,83,9,0.14)] hover:border-amber-200/80 hover:-translate-y-1.5 transition-all duration-300 ease-out focus:outline-none">

            {{-- قاب عکس ۱ در ۱ با زمینه گرم خنثی و بدون کشیدگی عکس --}}
            <div
                class="relative w-full aspect-square rounded-2xl overflow-hidden bg-stone-50 border border-stone-100 p-2.5 flex items-center justify-center flex-shrink-0">
                <img class="w-full h-full object-contain drop-shadow-2xs group-hover:scale-105 transition-transform duration-500 ease-out"
                    src="{{ $recipe->image_url }}" alt="{{ $recipe->title }}" loading="lazy">

                {{-- برچسب دسته‌بندی در صورت موجود بودن --}}
                @if(isset($recipe->category))
                    <span
                        class="absolute top-2.5 right-2.5 bg-white/95 backdrop-blur-xs text-[11px] font-bold text-stone-700 px-2.5 py-0.5 rounded-full shadow-2xs border border-stone-200/50">
                        {{ is_object($recipe->category) ? $recipe->category->name : $recipe->category }}
                    </span>
                @endif
            </div>

            {{-- محتوای متنی کارت با چیدمان و تایپوگرافی هماهنگ با صفحه اول --}}
            <div class="flex flex-1 flex-col justify-between pt-3.5 px-0.5">
                <div>
                    {{-- عنوان رسپی --}}
                    <h3
                        class="line-clamp-2 whitespace-pre-line break-words font-bold text-sm sm:text-base leading-snug text-stone-800 transition-colors duration-300 group-hover:text-amber-700 min-h-[2.75rem]">
                        {{ $recipe->display_title ?? $recipe->title }}
                    </h3>

                    {{-- متن توضیحات یا خلاصه رسپی --}}
                    @if (filled($recipe->display_body))
                        <p
                            class="mt-2 line-clamp-2 whitespace-pre-line break-words text-xs leading-[18px] text-stone-500 transition-colors duration-300 group-hover:text-stone-700 sm:text-sm">
                            {{ $recipe->display_body }}
                        </p>
                    @endif
                </div>

                {{-- نوار فوتر کارت: متن مشاهده رسپی و آیکون فلش با انیمیشن تعاملی --}}
                <div class="mt-4 flex items-center justify-between border-t border-stone-100 pt-3">
                    <span
                        class="text-xs font-semibold text-amber-700 transition-colors duration-300 group-hover:text-amber-800">
                        مشاهده رسپی
                    </span>

                    <svg class="h-4 w-4 shrink-0 text-amber-700 transition-transform duration-300 group-hover:-translate-x-0.5 group-hover:text-amber-800 rtl:rotate-180"
                        xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6" />
                    </svg>
                </div>
            </div>

        </a>
    </article>
@endif
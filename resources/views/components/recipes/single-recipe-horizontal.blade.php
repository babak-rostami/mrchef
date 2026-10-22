@props(['recipe'])

@if ($recipe)
    {{--
    ======================================================================
    باکس جدیدترین رسپی منتشر شده (Latest Recipe Featured Card)
    - دسکتاپ: عکس ۱:۱ در سمت راست، متن در سمت چپ
    - موبایل: عکس در بالا، متن در زیر
    - تم روشن، اشتهابرانگیز و لوکس
    ======================================================================
    --}}
    <article class="mb-6 mt-2">
        <a href="{{ route('recipes.show', $recipe->slug) }}" class="group block focus:outline-none">

            {{-- کادر اصلی با گوشه‌های گرد مدرن، بردر لطیف و سایه ملایم مجله‌ای --}}
            <div
                class="relative bg-white rounded-3xl p-4 sm:p-6 lg:p-7 border border-stone-100 shadow-[0_4px_24px_-4px_rgba(0,0,0,0.05)] hover:shadow-[0_20px_40px_-10px_rgba(180,83,9,0.12)] hover:border-green-200/80 transition-all duration-300 ease-out overflow-hidden flex flex-col md:flex-row items-center gap-6 lg:gap-8">

                {{-- هاله نوری بسیار ملایم در پس‌زمینه کارت برای گرما بخشیدن به فضای آشپزی --}}
                <div class="absolute -top-24 -right-24 w-60 h-60 bg-green-100/40 rounded-full blur-3xl pointer-events-none"
                    aria-hidden="true"></div>

                {{--
                بخش تصویر ۱ در ۱ (در موبایل بالا، در کامپیوتر سمت راست)
                استفاده از aspect-square و object-contain مانع کشیده شدن عکس می‌شود
                --}}
                <div class="w-full md:w-72 lg:w-80 xl:w-96 flex-shrink-0">
                    <div
                        class="relative w-full aspect-square rounded-2xl sm:rounded-3xl overflow-hidden bg-stone-50 border border-stone-100/80 p-3 sm:p-4 flex items-center justify-center">

                        {{-- عکس غذا --}}
                        <img class="w-full h-full object-contain drop-shadow-xs group-hover:scale-105 transition-transform duration-500 ease-out"
                            src="{{ $recipe->image_url }}" alt="{{ $recipe->title }}" loading="lazy">

                        {{-- نشان چشمک‌زن «جدیدترین رسپی» روی عکس --}}
                        <div
                            class="absolute top-3.5 right-3.5 inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-white/95 backdrop-blur-xs text-green-800 border border-stone-200/60 shadow-xs">
                            <span class="flex h-2 w-2 relative">
                                <span
                                    class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-green-500"></span>
                            </span>
                            جدیدترین رسپی
                        </div>
                    </div>
                </div>

                {{-- بخش متنی (در موبایل پایین، در کامپیوتر سمت چپ) --}}
                <div class="flex flex-col items-start justify-between flex-1 w-full py-1">

                    <div>
                        {{-- نشان کوچک بالای تیتر --}}
                        <div class="flex items-center gap-2 mb-3">
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg text-xs font-bold bg-green-50 text-green-700 border border-green-200/60">
                                <span>✦</span>
                                تازه منتشر شده
                            </span>
                            @if(isset($recipe->created_at))
                                <span class="text-xs text-stone-600">
                                    {{ $recipe->created_at->diffForHumans() }}
                                </span>
                            @endif
                        </div>

                        {{-- عنوان جذاب رسپی با تغییر رنگ ملایم هنگام هاور --}}
                        <h2
                            class="text-xl sm:text-2xl lg:text-3xl font-black text-stone-900 group-hover:text-green-800 transition-colors tracking-tight leading-snug mb-3">
                            {{ $recipe->display_title ?? $recipe->title }}
                        </h2>

                        {{-- متن توضیحات رسپی با خوانایی بالا و کنترل طول متن --}}
                        <p
                            class="text-stone-600 text-sm sm:text-base leading-relaxed line-clamp-3 sm:line-clamp-4 whitespace-pre-line mb-6">
                            {{ $recipe->display_body ?? $recipe->description }}
                        </p>
                    </div>

                    {{-- دکمه جذاب و اشتهاآور «دستور پخت» با آیکون SVG بهینه --}}
                    <div
                        class="inline-flex items-center gap-2.5 px-5 py-2.5 sm:px-6 sm:py-3 rounded-2xl bg-green-700 text-white font-bold text-xs sm:text-sm shadow-md shadow-green-600/20 group-hover:bg-green-800 group-hover:shadow-lg group-hover:shadow-green-700/25 transition-all duration-300">
                        <span>مشاهده دستور پخت کامل</span>
                        <div
                            class="w-6 h-6 rounded-xl bg-white/20 flex items-center justify-center transform group-hover:-translate-x-1 transition-transform">
                            <svg class="w-3.5 h-3.5 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </div>

                </div>

            </div>
        </a>
    </article>
@endif
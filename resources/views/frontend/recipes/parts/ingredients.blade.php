@if (!$ingredients->isEmpty())
    {{--
    ======================================================================
    بخش مواد اولیه رسپی (Ingredients Section)
    طراحی شاداب با پالت رنگی سبز (Emerald/Green) متناسب با طراوت سبزیجات و ادویه‌ها
    ======================================================================
    --}}
    <section aria-labelledby="ingredients-title"
        class="my-6 p-5 sm:p-7 rounded-3xl bg-gradient-to-b from-emerald-50/40 via-white to-stone-50/60 border border-emerald-100 shadow-[0_4px_24px_-4px_rgba(5,150,105,0.05)]">

        {{-- هدر بخش: عنوان همراه با نشان مواد تازه و تعداد اقلام --}}
        <div class="flex items-center justify-between mb-5 pb-3 border-b border-emerald-100/70">
            <div>
                <h2 id="ingredients-title"
                    class="text-xl sm:text-2xl font-black text-stone-900 tracking-tight flex items-center gap-2">
                    مواد اولیه لازم
                </h2>
            </div>

            {{-- نمایش تعداد اقلام مواد لازم --}}
            <span
                class="text-xs font-bold text-emerald-800 bg-emerald-50 px-3 py-1.5 rounded-2xl border border-emerald-200/60 shadow-2xs">
                {{ count($ingredients) }} قلم مواد لازم
            </span>
        </div>

        {{-- لیست منظم کارت‌های مواد اولیه در دو ستون --}}
        <ul class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
            @foreach ($ingredients as $ingredient)
                <li
                    class="group flex items-center bg-white px-3.5 sm:px-4 py-2.5 sm:py-3 rounded-2xl border border-stone-100 shadow-[0_2px_12px_-2px_rgba(0,0,0,0.04)] hover:shadow-md hover:shadow-emerald-500/10 hover:border-emerald-300 hover:-translate-y-1 transition-all duration-300 ease-out">

                    {{-- تصویر مربعی ۱ در ۱ ماده اولیه با قاب شیک و بدون دفرمه شدن --}}
                    <div
                        class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl bg-stone-50 border border-stone-100 p-1.5 flex items-center justify-center flex-shrink-0 ml-3.5 group-hover:bg-emerald-50/50 transition-colors">
                        <img class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-300"
                            src="{{ $ingredient->image_url }}" alt="{{ $ingredient->name }}" loading="lazy">
                    </div>

                    {{-- نام ماده اولیه --}}
                    <span class="text-sm sm:text-base font-bold text-stone-800 group-hover:text-emerald-900 transition-colors">
                        {{ $ingredient->name }}
                    </span>

                    {{-- مقدار و واحد در یک کادر اختصاصی شیک به رنگ سبز --}}
                    <div
                        class="mr-auto flex items-baseline gap-1 bg-emerald-50/70 border border-emerald-100/80 px-3 py-1 rounded-xl group-hover:bg-emerald-100/80 group-hover:border-emerald-200 transition-colors">
                        <span class="text-base sm:text-lg font-black text-emerald-800">
                            {{ $ingredient->amount == 0 ? '' : rtrim(rtrim(number_format((float) $ingredient->amount, 3, '.', ''), '0'), '.') }}</span>
                        <span class="text-xs font-semibold text-emerald-700">{{ $ingredient->unit_name }}</span>
                    </div>

                </li>
            @endforeach
        </ul>

    </section>
@endif
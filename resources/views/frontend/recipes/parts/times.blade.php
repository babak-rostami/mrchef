{{-- dl/dt/dd برای جفت‌های برچسب/مقدار، معنایی‌ترین تگ HTML برای این نوع داده‌ست --}}
<dl class="grid grid-cols-3 text-center my-4 sm:my-5 gap-2.5 sm:gap-3.5">

    {{-- زمان آماده‌سازی --}}
    <div
        class="group flex flex-col items-center justify-center bg-white rounded-2xl p-3 sm:p-4 border border-stone-100 shadow-[0_2px_12px_-2px_rgba(0,0,0,0.04)] hover:shadow-md hover:shadow-green-500/10 hover:border-green-200/70 hover:-translate-y-1 transition-all duration-300 ease-out">
        <div
            class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-green-50 text-green-700 flex items-center justify-center mb-1.5 sm:mb-2 group-hover:bg-green-500 group-hover:text-white transition-colors duration-300 shadow-2xs">
            <svg class="w-4 h-4 sm:w-4.5 sm:h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <dt class="text-[11px] sm:text-xs font-medium text-stone-600 mb-0.5 sm:mb-1">آماده‌سازی</dt>
        <dd class="text-sm sm:text-base font-black text-stone-900 group-hover:text-green-800 transition-colors">
            {{ $recipe->time_prepare }} <span class="text-[11px] sm:text-xs font-normal text-stone-600">دقیقه</span>
        </dd>
    </div>

    {{-- زمان کل پخت --}}
    <div
        class="group flex flex-col items-center justify-center bg-white rounded-2xl p-3 sm:p-4 border border-stone-100 shadow-[0_2px_12px_-2px_rgba(0,0,0,0.04)] hover:shadow-md hover:shadow-green-500/10 hover:border-green-200/70 hover:-translate-y-1 transition-all duration-300 ease-out">
        <div
            class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-green-50 text-green-700 flex items-center justify-center mb-1.5 sm:mb-2 group-hover:bg-green-500 group-hover:text-white transition-colors duration-300 shadow-2xs">
            <svg class="w-4 h-4 sm:w-4.5 sm:h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343a7.975 7.975 0 010 11.314z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9.879 16.121A3 3 0 1012.015 11L11 14H9c0 .768.293 1.536.879 2.121z" />
            </svg>
        </div>
        <dt class="text-[11px] sm:text-xs font-medium text-stone-600 mb-0.5 sm:mb-1">زمان کل</dt>
        <dd class="text-sm sm:text-base font-black text-stone-900 group-hover:text-green-800 transition-colors">
            {{ $recipe->time_cook }} <span class="text-[11px] sm:text-xs font-normal text-stone-600">دقیقه</span>
        </dd>
    </div>

    {{-- تعداد نفرات --}}
    <div
        class="group flex flex-col items-center justify-center bg-white rounded-2xl p-3 sm:p-4 border border-stone-100 shadow-[0_2px_12px_-2px_rgba(0,0,0,0.04)] hover:shadow-md hover:shadow-green-500/10 hover:border-green-200/70 hover:-translate-y-1 transition-all duration-300 ease-out">
        <div
            class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-green-50 text-green-700 flex items-center justify-center mb-1.5 sm:mb-2 group-hover:bg-green-500 group-hover:text-white transition-colors duration-300 shadow-2xs">
            <svg class="w-4 h-4 sm:w-4.5 sm:h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
        </div>
        <dt class="text-[11px] sm:text-xs font-medium text-stone-600 mb-0.5 sm:mb-1">تعداد نفرات</dt>
        <dd class="text-sm sm:text-base font-black text-stone-900 group-hover:text-green-800 transition-colors">
            {{ $recipe->servings }} <span class="text-[11px] sm:text-xs font-normal text-stone-600">نفر</span>
        </dd>
    </div>

</dl>
{{-- کارت پروفایل: توی همه‌ی صفحات داشبورد. آپلود تصویر با AJAX (resources/js/dashboard/avatar.js) --}}
<section aria-label="پروفایل" class="bg-white border border-gray-100 shadow-sm rounded-2xl overflow-hidden">

    {{-- نوار تزئینی بالای کارت (فقط تبلت/دسکتاپ) --}}
    <div class="hidden md:block h-20 bg-gradient-to-l from-emerald-500 to-teal-500 relative" aria-hidden="true">
        <div
            class="absolute inset-0 opacity-20 bg-[radial-gradient(circle_at_20%_30%,white_1px,transparent_1px)] [background-size:14px_14px]">
        </div>
    </div>

    <div class="p-5 md:pt-0">
        <div class="flex md:flex-col items-center gap-4">

            <div class="relative shrink-0 md:-mt-12" data-avatar-uploader
                data-url="{{ route('dashboard.avatar.update') }}">
                <img data-user-avatar="full" src="{{ $user->image_url }}" alt="عکس پروفایل {{ $user->name }}"
                    class="w-20 h-20 md:w-24 md:h-24 rounded-full object-cover border-4 border-white shadow-md bg-white">

                <button type="button" data-avatar-trigger aria-label="تغییر تصویر پروفایل" title="تغییر تصویر پروفایل"
                    class="absolute bottom-0 left-0 w-8 h-8 flex items-center justify-center rounded-full bg-emerald-600 text-white text-xs ring-4 ring-white shadow hover:bg-emerald-700 hover:scale-105 transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                    <i class="fa fa-camera" aria-hidden="true"></i>
                </button>

                {{-- وضعیت Loading هنگام آپلود --}}
                <div data-avatar-loading aria-hidden="true"
                    class="hidden absolute inset-0 rounded-full bg-black/50 items-center justify-center text-white">
                    <i class="fa fa-spinner fa-spin text-xl"></i>
                </div>

                <input type="file" data-avatar-input accept="image/jpeg,image/png,image/webp" class="hidden">
            </div>

            <div class="min-w-0 text-right md:text-center">
                <h2 class="font-bold text-gray-800 truncate">{{ $user->name }}</h2>

                @if (filled($user->username))
                    <p class="text-sm text-gray-400 truncate" dir="ltr">{{ '@' . $user->username }}</p>
                @endif

                <div class="mt-2">
                    @if ($user->hasVerifiedEmail())
                        <span
                            class="inline-flex items-center gap-1.5 text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100 rounded-full px-2.5 py-0.5">
                            <i class="fa fa-circle-check text-[10px]" aria-hidden="true"></i>
                            ایمیل تأییدشده
                        </span>
                    @else
                        <span
                            class="inline-flex items-center gap-1.5 text-xs font-medium bg-amber-50 text-amber-700 ring-1 ring-amber-100 rounded-full px-2.5 py-0.5">
                            <i class="fa fa-circle-exclamation text-[10px]" aria-hidden="true"></i>
                            ایمیل تأییدنشده
                        </span>
                    @endif
                </div>
            </div>
        </div>

        @if (filled($user->about))
            <p
                class="mt-4 pt-4 border-t border-gray-100 text-sm text-gray-600 leading-loose whitespace-pre-line break-words md:text-center">
                {{ $user->about }}</p>
        @endif

        <p data-avatar-feedback role="status" aria-live="polite" class="hidden mt-3 text-sm rounded-xl px-3 py-2"></p>
        <p class="mt-3 text-[11px] text-gray-400 leading-relaxed md:text-center">فرمت‌های مجاز: JPG، PNG و WebP، حداکثر
            ۲ مگابایت</p>
    </div>
</section>
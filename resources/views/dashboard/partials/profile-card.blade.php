{{-- کارت پروفایل: توی همه‌ی صفحات داشبورد. آپلود تصویر با AJAX (resources/js/dashboard/avatar.js) --}}
<section aria-label="پروفایل" class="bg-gray-50 rounded-2xl p-5">

    <div class="flex md:flex-col items-center gap-4">

        <div class="relative shrink-0" data-avatar-uploader data-url="{{ route('dashboard.avatar.update') }}">
            <img data-user-avatar="full" src="{{ $user->image_url }}" alt="عکس پروفایل {{ $user->name }}"
                class="w-20 h-20 md:w-28 md:h-28 rounded-full object-cover border-4 border-white shadow bg-white">

            <button type="button" data-avatar-trigger aria-label="تغییر تصویر پروفایل" title="تغییر تصویر پروفایل"
                class="absolute -bottom-1 -left-1 w-9 h-9 flex items-center justify-center rounded-full bg-emerald-600 text-white shadow hover:bg-emerald-700 transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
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
                <p class="text-sm text-gray-500 truncate" dir="ltr">{{ '@' . $user->username }}</p>
            @endif

            <div class="mt-2">
                @if ($user->hasVerifiedEmail())
                    @include('components.helper.badge', ['title' => 'ایمیل تأییدشده', 'class' => 'success'])
                @else
                    @include('components.helper.badge', ['title' => 'ایمیل تأییدنشده', 'class' => 'warning'])
                @endif
            </div>
        </div>
    </div>

    @if (filled($user->about))
        <p class="mt-4 text-sm text-gray-600 leading-loose whitespace-pre-line break-words">{{ $user->about }}</p>
    @endif

    <p data-avatar-feedback role="status" aria-live="polite" class="hidden mt-3 text-sm rounded-xl px-3 py-2"></p>
    <p class="mt-3 text-xs text-gray-400">فرمت‌های مجاز: JPG، PNG و WebP، حداکثر ۲ مگابایت</p>
</section>

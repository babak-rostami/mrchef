<header class="sticky top-3 z-50 px-3 md:px-8 lg:px-32 xl:px-44 transition-all">
    <nav class="flex items-center justify-between py-2.5 px-5 bg-white/85 backdrop-blur-md border border-gray-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] rounded-2xl"
        aria-label="منوی اصلی">

        {{-- Logo --}}
        <a href="{{ url('/') }}" class="group flex items-center gap-2.5 py-1" aria-label="Mrchef، بازگشت به صفحه اصلی">
            <div
                class="relative flex items-center justify-center transition-transform duration-300 group-hover:scale-110 group-hover:-rotate-6">
                <img src="{{ config('images.ftp_path') . '/files/icon/chef-icon-36.png' }}" alt="لوگوی Mrchef"
                    width="34" height="34" class="drop-shadow-sm">
            </div>
            <span class="text-xl font-bold tracking-tight text-gray-800 transition-colors group-hover:text-emerald-600">
                Behnam<span class="text-emerald-600">chef</span>
            </span>
        </a>

        {{-- Center Menu --}}
        <ul class="hidden md:flex items-center gap-1.5 text-sm font-medium text-gray-600">
            <li>
                <a href="{{ route('recipes.index') }}"
                    class="px-3.5 py-2 rounded-xl transition-all duration-200 hover:text-emerald-600 hover:bg-emerald-50/70">
                    رسپی‌ها
                </a>
            </li>

            <li>
                <a href="{{ route('about') }}"
                    class="px-3.5 py-2 rounded-xl transition-all duration-200 hover:text-emerald-600 hover:bg-emerald-50/70">
                    درباره ما
                </a>
            </li>

            <li>
                <a href="{{ route('contact.show') }}"
                    class="px-3.5 py-2 rounded-xl transition-all duration-200 hover:text-emerald-600 hover:bg-emerald-50/70">
                    تماس با ما
                </a>
            </li>

            {{-- Modern Search Capsule --}}
            <li class="ms-2">
                <button onclick="openModal('main-search')" type="button"
                    class="flex items-center gap-2 px-3 py-1.5 text-xs text-gray-500 bg-gray-100/80 hover:bg-emerald-50 hover:text-emerald-600 hover:border-emerald-200/60 border border-transparent rounded-full transition-all duration-200 cursor-pointer">
                    <svg class="w-3.5 h-3.5 text-gray-400 group-hover:text-emerald-600" fill="none"
                        stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M21 21l-4.35-4.35m1.85-5.4a7.25 7.25 0 11-14.5 0 7.25 7.25 0 0114.5 0z" />
                    </svg>
                    <span>جستجو...</span>
                </button>
            </li>
        </ul>

        {{-- Profile / Auth --}}
        <div class="flex items-center">
            @auth('user')
                <a href="{{ route('dashboard.index') }}" aria-label="حساب کاربری و داشبورد"
                    class="relative group block rounded-full focus:outline-none">
                    <div
                        class="w-10 h-10 rounded-full overflow-hidden ring-2 ring-emerald-500/20 group-hover:ring-emerald-500 transition-all duration-300 shadow-sm">
                        <img data-user-avatar="thumb" src="{{ auth('user')->user()->thumb_url }}"
                            alt="عکس پروفایل {{ auth('user')->user()->name }}"
                            class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                    </div>
                    {{-- Active dot indicator --}}
                    <span
                        class="absolute bottom-0 end-0 block h-2.5 w-2.5 rounded-full bg-emerald-500 ring-2 ring-white"></span>
                </a>
            @else
                <button type="button" onclick="openModal('user-login')" aria-label="ورود یا ثبت‌نام"
                    class="group flex items-center gap-2 py-2 px-4 rounded-xl text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 active:scale-95 shadow-sm hover:shadow-md hover:shadow-emerald-600/20 transition-all duration-200 cursor-pointer">
                    <svg class="w-4 h-4 transition-transform duration-200 group-hover:-translate-x-0.5" fill="none"
                        stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                    </svg>
                    <span>ورود / عضویت</span>
                </button>
            @endauth
        </div>

    </nav>
</header>
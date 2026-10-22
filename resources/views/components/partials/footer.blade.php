<footer class="bg-gray-50 rounded-2xl mt-10 md:mx-8 lg:mx-44 mb-14 md:mb-0">
    <div class="container mx-auto py-8 text-center">

        <nav aria-label="لینک‌های فوتر" class="mb-4">
            <ul class="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm text-gray-600">
                <li><a href="{{ route('home') }}" class="hover:text-emerald-600">خانه</a></li>
                <li><a href="{{ route('recipes.index') }}" class="hover:text-emerald-600">رسپی‌ها</a></li>
                <li><a href="{{ route('about') }}" class="hover:text-emerald-600">درباره ما</a></li>
                <li><a href="{{ route('contact.show') }}" class="hover:text-emerald-600">تماس با ما</a></li>
            </ul>
        </nav>

        <ul class="flex justify-center gap-5 text-xl mt-2 text-gray-600" aria-label="شبکه‌های اجتماعی">

            {{-- اینستاگرام --}}
            <li>
                <a href="https://www.instagram.com/mrchef.iran" target="_blank" rel="noopener noreferrer"
                    class="hover:text-pink-600 transition-colors duration-200" aria-label="اینستاگرام Mrchef">
                    <i class="fab fa-instagram" aria-hidden="true"></i>
                </a>
            </li>

            {{-- یوتیوب --}}
            <li>
                <a href="https://www.youtube.com/@behnamrostami" target="_blank" rel="noopener noreferrer"
                    class="hover:text-red-600 transition-colors duration-200" aria-label="یوتیوب Mrchef">
                    <i class="fab fa-youtube" aria-hidden="true"></i>
                </a>
            </li>

            {{-- تلگرام --}}
            <li>
                <a href="https://t.me/+gEZQxY3d25UzYmY0" target="_blank" rel="noopener noreferrer"
                    class="hover:text-sky-500 transition-colors duration-200" aria-label="تلگرام Mrchef">
                    <i class="fab fa-telegram-plane" aria-hidden="true"></i>
                </a>
            </li>

            {{-- آپارات --}}
            <li>
                <a href="https://www.aparat.com/mrchef.iran" target="_blank" rel="noopener noreferrer"
                    class="hover:text-rose-600 transition-colors duration-200" aria-label="آپارات Mrchef">
                    <span class="font-black text-sm">آپارات</span>
                </a>
            </li>

        </ul>

        <p class="mb-1 mt-4 text-sm text-gray-500">
            © {{ date('Y') }} بهنام رستمی | با عشق برای عاشقان آشپزی ❤️
        </p>

    </div>
</footer>
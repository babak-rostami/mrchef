{{-- منوی داشبورد --}}
<nav aria-label="منوی داشبورد"
    class="flex flex-nowrap md:flex-col gap-2 md:gap-1 overflow-x-auto overflow-y-hidden md:overflow-visible pb-1 md:pb-2 md:p-2 md:bg-white md:border md:border-gray-100 md:shadow-sm md:rounded-2xl [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">

    <x-dashboard.nav-link route="dashboard.index" icon="fa-house">
        داشبورد
    </x-dashboard.nav-link>

    <x-dashboard.nav-link route="dashboard.edit" icon="fa-user-pen">
        ویرایش اطلاعات
    </x-dashboard.nav-link>

    <x-dashboard.nav-link route="dashboard.comments" icon="fa-comments">
        نظرات من
    </x-dashboard.nav-link>

    <x-dashboard.nav-link route="dashboard.notifications" icon="fa-bell">
        اعلان‌ها
    </x-dashboard.nav-link>

    <form action="{{ route('logout') }}" method="POST"
        class="shrink-0 md:shrink md:mt-1 md:pt-1 md:border-t md:border-gray-100">

        @csrf

        <button type="submit"
            class="group shrink-0 flex items-center gap-2.5 px-3 py-2 rounded-xl text-sm font-medium whitespace-nowrap bg-white md:bg-transparent border border-gray-100 md:border-transparent text-red-500 hover:bg-red-50 transition cursor-pointer">

            <span aria-hidden="true"
                class="w-8 h-8 shrink-0 rounded-lg bg-red-50 group-hover:bg-red-100 flex items-center justify-center text-sm transition">
                <i class="fa fa-right-from-bracket"></i>
            </span>

            <span>خروج از حساب</span>

        </button>
    </form>

</nav>
{{-- منوی داشبورد: موبایل = تب‌های افقی قابل اسکرول، تبلت/دسکتاپ = لیست عمودی --}}
<nav aria-label="منوی داشبورد" class="flex md:flex-col gap-2 overflow-x-auto md:overflow-visible pb-1 md:pb-0">

    <x-dashboard.nav-link route="dashboard.index" icon="fa-house">داشبورد</x-dashboard.nav-link>
    <x-dashboard.nav-link route="dashboard.edit" icon="fa-pen">ویرایش اطلاعات</x-dashboard.nav-link>
    <x-dashboard.nav-link route="dashboard.comments" icon="fa-comments">نظرات من</x-dashboard.nav-link>

    <form action="{{ route('logout') }}" method="POST" class="contents md:block">
        @csrf
        <button type="submit"
            class="w-full flex items-center gap-2 px-4 py-2.5 rounded-2xl text-sm font-medium whitespace-nowrap bg-gray-50 text-red-500 hover:bg-red-50 transition cursor-pointer">
            <i class="fa fa-right-from-bracket" aria-hidden="true"></i>
            <span>خروج از حساب</span>
        </button>
    </form>

</nav>

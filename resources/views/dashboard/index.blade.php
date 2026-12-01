@extends('dashboard.layout')

@section('title', 'داشبورد')
@section('dashboard-title', 'داشبورد')

@section('dashboard-content')

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

        <a href="{{ route('dashboard.edit') }}"
            class="group bg-white border border-gray-100 rounded-2xl p-5 flex items-start gap-4 shadow-sm hover:shadow-md hover:border-emerald-100 hover:-translate-y-0.5 transition duration-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/40">
            <span aria-hidden="true"
                class="w-12 h-12 shrink-0 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl group-hover:bg-emerald-600 group-hover:text-white transition duration-300">
                <i class="fa fa-user-pen"></i>
            </span>
            <div class="min-w-0 flex-1">
                <h2 class="font-bold text-gray-800">ویرایش اطلاعات</h2>
                <p class="mt-1 text-gray-500 text-sm leading-relaxed">نام، ایمیل، شماره تلفن و متن «درباره من»</p>
            </div>
            <i class="fa fa-chevron-left text-xs text-gray-300 mt-2 group-hover:text-emerald-600 group-hover:-translate-x-1 transition duration-300"
                aria-hidden="true"></i>
        </a>

        <a href="{{ route('dashboard.comments') }}"
            class="group bg-white border border-gray-100 rounded-2xl p-5 flex items-start gap-4 shadow-sm hover:shadow-md hover:border-emerald-100 hover:-translate-y-0.5 transition duration-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/40">
            <span aria-hidden="true"
                class="w-12 h-12 shrink-0 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl group-hover:bg-emerald-600 group-hover:text-white transition duration-300">
                <i class="fa fa-comments"></i>
            </span>
            <div class="min-w-0 flex-1">
                <h2 class="font-bold text-gray-800">نظرات من</h2>
                <p class="mt-1 text-gray-500 text-sm leading-relaxed">
                    @if ($commentsCount > 0)
                        {{ $commentsCount }} نظر ثبت کرده‌اید
                    @else
                        هنوز نظری ثبت نکرده‌اید
                    @endif
                </p>
            </div>
            <i class="fa fa-chevron-left text-xs text-gray-300 mt-2 group-hover:text-emerald-600 group-hover:-translate-x-1 transition duration-300"
                aria-hidden="true"></i>
        </a>

        <a href="{{ route('dashboard.notifications') }}"
            class="group bg-white border border-gray-100 rounded-2xl p-5 flex items-start gap-4 shadow-sm hover:shadow-md hover:border-emerald-100 hover:-translate-y-0.5 transition duration-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/40">
            <span aria-hidden="true"
                class="w-12 h-12 shrink-0 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl group-hover:bg-emerald-600 group-hover:text-white transition duration-300">
                <i class="fa fa-bell"></i>
            </span>
            <div class="min-w-0 flex-1">
                <h2 class="font-bold text-gray-800">اعلان‌ها و راه‌های ارتباطی</h2>
                <p class="mt-1 text-gray-500 text-sm leading-relaxed">اتصال تلگرام و بله برای دریافت اعلان‌های سایت</p>
            </div>
            <i class="fa fa-chevron-left text-xs text-gray-300 mt-2 group-hover:text-emerald-600 group-hover:-translate-x-1 transition duration-300"
                aria-hidden="true"></i>
        </a>

    </div>

    {{-- حالت کاربر تازه‌وارد: اطلاعات هنوز کامل نیست --}}
    @if (blank($user->phone) || blank($user->about))
        <div
            class="mt-5 flex flex-col sm:flex-row sm:items-center gap-3 bg-emerald-50/70 border border-emerald-100 rounded-2xl p-4">
            <div class="flex items-center gap-3 flex-1 min-w-0">
                <span aria-hidden="true"
                    class="w-10 h-10 shrink-0 rounded-xl bg-white text-emerald-600 flex items-center justify-center shadow-sm">
                    <i class="fa fa-circle-info"></i>
                </span>
                <p class="text-sm text-emerald-800 leading-relaxed">اطلاعات پروفایل شما هنوز کامل نیست.</p>
            </div>
            <a href="{{ route('dashboard.edit') }}"
                class="shrink-0 inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-5 py-2.5 rounded-xl transition">
                تکمیل اطلاعات
                <i class="fa fa-arrow-left text-xs" aria-hidden="true"></i>
            </a>
        </div>
    @endif

@endsection
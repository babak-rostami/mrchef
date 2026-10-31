@extends('dashboard.layout')

@section('title', 'داشبورد')
@section('dashboard-title', 'داشبورد')

@section('dashboard-content')

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

        <a href="{{ route('dashboard.edit') }}"
            class="bg-gray-50 rounded-2xl p-5 flex flex-col items-center text-center gap-2 hover:-translate-y-1 hover:bg-gray-100 duration-300">
            <i class="fa fa-pen text-3xl text-emerald-600" aria-hidden="true"></i>
            <h2 class="font-bold">ویرایش اطلاعات</h2>
            <p class="text-gray-500 text-sm">نام، ایمیل، شماره تلفن و متن «درباره من»</p>
        </a>

        <a href="{{ route('dashboard.comments') }}"
            class="bg-gray-50 rounded-2xl p-5 flex flex-col items-center text-center gap-2 hover:-translate-y-1 hover:bg-gray-100 duration-300">
            <i class="fa fa-comments text-3xl text-emerald-600" aria-hidden="true"></i>
            <h2 class="font-bold">نظرات من</h2>
            <p class="text-gray-500 text-sm">
                @if ($commentsCount > 0)
                    {{ $commentsCount }} نظر ثبت کرده‌اید
                @else
                    هنوز نظری ثبت نکرده‌اید
                @endif
            </p>
        </a>

    </div>

    {{-- حالت کاربر تازه‌وارد: اطلاعات هنوز کامل نیست --}}
    @if (blank($user->phone) || blank($user->about))
        <div class="mt-4 bg-emerald-50 border border-emerald-100 text-emerald-800 rounded-2xl p-4 text-sm leading-relaxed">
            اطلاعات پروفایل شما هنوز کامل نیست.
            <a href="{{ route('dashboard.edit') }}" class="font-bold underline hover:text-emerald-900">
                تکمیل اطلاعات
            </a>
        </div>
    @endif

@endsection

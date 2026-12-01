@extends('dashboard.layout')

@section('title', 'ویرایش اطلاعات')
@section('dashboard-title', 'ویرایش اطلاعات')

@section('dashboard-content')

    {{-- اعتبارسنجی فرانت با کامپوننت‌های x-form و resources/js/dashboard/edit.js؛
    اعتبارسنجی اصلی و نهایی سمت سرور توی UpdateProfileRequest انجام میشه --}}
    <form id="profile-update-form" action="{{ route('dashboard.profile.update') }}" method="POST" novalidate
        class="bg-white border border-gray-100 shadow-sm rounded-2xl p-5 md:p-7 space-y-5">
        @csrf
        @method('PUT')

        <x-form.edit.input name="name" id="name" title="نام" placeholder="مثال: علی محمدی" :required="true"
            msg="بین ۳ تا ۵۰ کاراکتر" :roles="['min-len' => 3, 'max-len' => 50]" :value="old('name', $user->name)" />

        @if ($user->hasVerifiedEmail())
            {{-- ایمیل تاییدشده فقط نمایش داده میشه --}}
            <x-form.edit.readonly id="email" title="ایمیل" msg="ایمیل تأییدشده قابل تغییر نیست." :value="$user->email" />
        @else
            <x-form.edit.input name="email" id="email" title="ایمیل" placeholder="example@email.com" :required="true"
                msg="با تغییر ایمیل، باید ایمیل جدید را دوباره تأیید کنید." :roles="['max-len' => 100]" :value="old('email', $user->email)" />
        @endif

        <x-form.edit.input name="phone" id="phone" title="شماره تلفن" placeholder="09123456789"
            msg="شماره موبایل با 09 شروع می‌شود (اختیاری)" :roles="['max-len' => 11]" :value="old('phone', $user->phone)" />

        <x-form.edit.textarea name="about" id="about" title="درباره من" placeholder="یک متن کوتاه درباره خودتان بنویسید..."
            msg="حداکثر ۲۰۰ کاراکتر؛ زیر نام شما در نظرات نمایش داده می‌شود (اختیاری)" :roles="['max-len' => 200]"
            :value="old('about', $user->about)" />

        <div class="pt-5 border-t border-gray-100">
            <x-form.edit.submit title="ذخیره تغییرات" />
        </div>
    </form>

@endsection

@push('scripts')
    @vite(['resources/js/dashboard/edit.js'])
@endpush
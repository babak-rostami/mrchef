@extends('layouts.app')

@section('title', 'ویرایش کاربر')

@section('content')

    <x-partials.breadcrumb panel="admin" page="ویرایش" :parents="[
        ['url' => route('admin.users.index'), 'title' => 'مدیریت کاربران'],
        ['url' => route('admin.users.show', $user->id), 'title' => $user->name],
    ]" />

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44">

        <div class="flex items-center gap-3 mb-6">
            <img src="{{ $user->thumb_url }}" alt="" class="w-12 h-12 rounded-full object-cover">
            <h3 class="text-xl font-bold">ویرایش {{ $user->name }}</h3>
        </div>

        <div class="flex justify-center">
            <form id="admin-user-update-form" action="{{ route('admin.users.update', $user->id) }}" method="POST"
                novalidate class="w-full space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    <x-form.edit.input name="name" id="name" title="نام" placeholder="مثال: علی محمدی"
                        :required="true" msg="بین ۳ تا ۵۰ کاراکتر" :roles="['min-len' => 3, 'max-len' => 50]"
                        :value="old('name', $user->name)" />

                    <x-form.edit.input name="username" id="username" title="نام کاربری" placeholder="مثال: ali"
                        :required="true" msg="فقط حروف انگلیسی و عدد (ذخیره با حروف کوچک)"
                        :roles="['min-len' => 3, 'max-len' => 30]" :value="old('username', $user->username)" />

                    <x-form.edit.input name="email" id="email" title="ایمیل" placeholder="example@email.com"
                        :required="true" msg="ذخیره با حروف کوچک" :roles="['max-len' => 100]"
                        :value="old('email', $user->email)" />

                    <x-form.edit.input name="phone" id="phone" title="شماره تلفن" placeholder="09123456789"
                        msg="شماره موبایل با 09 شروع می‌شود (اختیاری)" :roles="['max-len' => 11]"
                        :value="old('phone', $user->phone)" />

                    <x-form.edit.select title="وضعیت تأیید ایمیل" name="email_verified" id="email_verified"
                        :arrayItems="$yes_no_options" :required="true"
                        :value="old('email_verified', $user->hasVerifiedEmail() ? 1 : 0)"
                        msg="اگر ایمیل را تغییر می‌دهید و این گزینه روی «تأییدشده» بماند، ایمیل جدید هم تأییدشده ثبت می‌شود." />

                    <x-form.edit.select title="وضعیت بررسی اطلاعات" name="profile_review_status"
                        id="profile_review_status" :arrayItems="$review_options" :required="true"
                        :value="old('profile_review_status', (int) $user->profile_review_status)"
                        msg="با انتخاب «بررسی‌شده»، کاربر از صف بررسی خارج می‌شود." />
                </div>

                <x-form.edit.textarea name="about" id="about" title="درباره من"
                    placeholder="یک متن کوتاه درباره کاربر..." msg="حداکثر ۲۰۰ کاراکتر؛ زیر نام کاربر در نظرات نمایش داده می‌شود"
                    :roles="['max-len' => 200]" :value="old('about', $user->about)" />

                <x-form.edit.submit title="ذخیره تغییرات" />
            </form>
        </div>
    </div>

@endsection

@push('scripts')
    @vite(['resources/js/user-admin/edit.js'])
@endpush

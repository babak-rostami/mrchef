@extends('layouts.app')

{{-- صفحات داشبورد خصوصین؛ نباید ایندکس بشن --}}
@section('robots', 'noindex, nofollow')

@section('content')

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-10">

        {{-- هشدار تایید نشدن ایمیل: توی همه‌ی صفحات داشبورد (فقط وقتی ایمیل تایید نشده) --}}
        @include('dashboard.partials.email-alert')

        {{-- هشدار «اعلان‌های شما فعال نیستند»: فقط وقتی نه تلگرام متصله نه بله --}}
        @include('dashboard.partials.messenger-alert')

        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-6 items-start">

            <aside class="md:col-span-1 space-y-4">
                @include('dashboard.partials.profile-card')
                @include('dashboard.partials.nav')
            </aside>

            <section class="md:col-span-2 lg:col-span-3 min-w-0">
                <div class="flex items-center gap-3 mb-5">
                    <span class="w-1.5 h-7 rounded-full bg-gradient-to-b from-emerald-400 to-emerald-600"
                        aria-hidden="true"></span>
                    <h1 class="text-xl font-extrabold text-gray-800">@yield('dashboard-title')</h1>
                </div>

                @yield('dashboard-content')
            </section>

        </div>
    </div>

@endsection

@push('scripts')
    @vite(['resources/js/dashboard/index.js'])
@endpush
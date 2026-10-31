@extends('layouts.app')

{{-- صفحات داشبورد خصوصین؛ نباید ایندکس بشن --}}
@section('robots', 'noindex, nofollow')

@section('content')

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-8">

        {{-- هشدار تایید نشدن ایمیل: توی همه‌ی صفحات داشبورد (فقط وقتی ایمیل تایید نشده) --}}
        @include('dashboard.partials.email-alert')

        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-6">

            <aside class="md:col-span-1 space-y-4">
                @include('dashboard.partials.profile-card')
                @include('dashboard.partials.nav')
            </aside>

            <section class="md:col-span-2 lg:col-span-3 min-w-0">
                <h1 class="text-xl font-extrabold text-gray-700 mb-4">@yield('dashboard-title')</h1>
                @yield('dashboard-content')
            </section>

        </div>
    </div>

@endsection

@push('scripts')
    @vite(['resources/js/dashboard/index.js'])
@endpush

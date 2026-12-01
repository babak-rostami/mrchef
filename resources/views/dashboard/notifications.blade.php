@extends('dashboard.layout')

@section('title', 'اعلان‌ها و راه‌های ارتباطی')
@section('dashboard-title', 'اعلان‌ها و راه‌های ارتباطی')

@section('dashboard-content')

    <div class="flex items-start gap-3 bg-white border border-gray-100 shadow-sm rounded-2xl p-4 mb-5">
        <span aria-hidden="true"
            class="w-10 h-10 shrink-0 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
            <i class="fa fa-bell"></i>
        </span>
        <p class="text-sm text-gray-500 leading-loose">
            حساب تلگرام یا بله‌تان را متصل کنید تا اعلان‌های سایت، مثل پاسخ به نظرهایتان، همان‌جا برایتان ارسال شود.
            اگر هر دو را متصل کنید، اعلان‌ها در هر دو می‌آید.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        @foreach ($messengers as $messenger)
            @include('dashboard.partials.messenger-card', ['messenger' => $messenger])
        @endforeach
    </div>

    {{-- مودال هر پیام‌رسان (فقط وقتی ربات‌ش توی .env تنظیم شده) --}}
    @foreach ($messengers as $messenger)
        @include('dashboard.partials.messenger-modal', ['messenger' => $messenger, 'linkTtl' => $linkTtl])
    @endforeach

@endsection

@push('scripts')
    @vite(['resources/js/dashboard/messengers.js'])
@endpush
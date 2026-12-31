{{-- Timeline وضعیت سفارش برای مشتری. مرحله‌ها از OrderStatus::timelineLabels میان؛ لغو/مرجوعی نوار جدا نشون میده. --}}
@props(['order'])

@php
    $labels = \App\Enums\Shop\OrderStatus::timelineLabels();
    $current = $order->status->timelineIndex();
@endphp

@if ($current === null)
    <div class="flex items-center gap-3 rounded-2xl border border-red-100 bg-red-50 p-4 text-red-700">
        <i class="fa fa-circle-xmark text-xl" aria-hidden="true"></i>
        <span class="font-bold">این سفارش {{ $order->status->label() }} است.</span>
    </div>
@else
    <ol class="flex items-start" aria-label="مراحل سفارش">
        @foreach ($labels as $index => $label)
            @php
                $state = $index < $current ? 'done' : ($index === $current ? 'current' : 'upcoming');
            @endphp
            <li class="relative flex-1 text-center" @if ($state === 'current') aria-current="step" @endif>
                @unless ($loop->last)
                    <span aria-hidden="true"
                        class="absolute right-1/2 top-4 h-0.5 w-full {{ $index < $current ? 'bg-emerald-500' : 'bg-gray-200' }}"></span>
                @endunless
                <span
                    class="relative z-10 mx-auto flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold
                        {{ $state === 'done' ? 'bg-emerald-600 text-white' : ($state === 'current' ? 'bg-emerald-600 text-white ring-4 ring-emerald-100' : 'bg-gray-200 text-gray-500') }}">
                    @if ($state === 'done')
                        <i class="fa fa-check" aria-hidden="true"></i>
                    @else
                        {{ $index + 1 }}
                    @endif
                </span>
                <span class="mt-2 block text-[11px] leading-5 sm:text-xs {{ $state === 'upcoming' ? 'text-gray-400' : 'font-bold text-gray-800' }}">{{ $label }}</span>
            </li>
        @endforeach
    </ol>
@endif

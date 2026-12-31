{{-- قیمت نهایی + قیمت خط‌خورده‌ی اصلی (اگه تخفیف داره). from: برای محصول با تنوع، «از ... تومان» --}}
@props(['price', 'regular' => null, 'from' => false])

@php
    $hasDiscount = $regular !== null && (int) $regular > (int) $price;
@endphp

<div {{ $attributes->class(['flex flex-wrap items-baseline gap-x-2 gap-y-0.5']) }}>
    @if ($hasDiscount)
        <del class="text-xs text-stone-400">{{ \App\Support\Shop\Money::format((int) $regular) }}</del>
    @endif
    <span class="font-black text-stone-900">
        @if ($from)
            <span class="text-xs font-medium text-stone-500">از</span>
        @endif
        <x-shop.money :amount="$price" />
    </span>
</div>

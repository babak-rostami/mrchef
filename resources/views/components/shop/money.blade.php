{{-- مبلغ (تومان) با جداکننده‌ی هزارگان. استفاده: <x-shop.money :amount="$total" class="font-bold" /> --}}
@props(['amount'])

<span {{ $attributes }}>{{ \App\Support\Shop\Money::format((int) $amount) }}
    <span class="text-[0.72em] font-normal">{{ config('shop.currency.label') }}</span></span>

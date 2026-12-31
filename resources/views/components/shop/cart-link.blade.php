{{-- لینک سبد خرید با شمارنده‌ی اقلام؛ داخل هدر: <x-shop.cart-link /> --}}
<a href="{{ route('shop.cart.show') }}" aria-label="سبد خرید{{ $count > 0 ? ' (' . $count . ' قلم)' : '' }}"
    class="relative flex h-10 w-10 items-center justify-center rounded-xl text-gray-600 transition hover:bg-emerald-50 hover:text-emerald-600">
    <i class="fa fa-cart-shopping" aria-hidden="true"></i>
    @if ($count > 0)
        <span
            class="absolute -left-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-600 px-1 text-[11px] font-bold text-white">{{ $count }}</span>
    @endif
</a>

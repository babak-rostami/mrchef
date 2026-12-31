{{-- کارت یک محصول توی لیست فروشگاه. قیمت‌ها از ستون‌های خلاصه‌ی محصول میان (min_price و min_regular_price) --}}
@props(['product'])

@php
    $discount = $product->discount_percent;
@endphp

<article>
    <a href="{{ route('shop.product', $product->slug) }}"
        class="group flex h-full flex-col rounded-3xl border border-stone-100 bg-white p-3 shadow-[0_4px_20px_-4px_rgba(0,0,0,0.05)] transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-emerald-200/80 hover:shadow-[0_14px_30px_-6px_rgba(5,150,105,0.14)] focus:outline-none">

        <div
            class="relative flex aspect-square w-full items-center justify-center overflow-hidden rounded-2xl border border-stone-100 bg-stone-50 p-2.5">
            <img src="{{ $product->thumb_url }}" alt="{{ $product->title }}" loading="lazy"
                class="h-full w-full object-contain transition-transform duration-500 ease-out group-hover:scale-105 {{ $product->in_stock ? '' : 'opacity-50' }}">

            @if ($discount > 0 && $product->in_stock)
                <span class="absolute right-2.5 top-2.5 rounded-full bg-rose-600 px-2.5 py-0.5 text-[11px] font-bold text-white">
                    {{ $discount }}٪ تخفیف
                </span>
            @endif

            @unless ($product->in_stock)
                <span class="absolute left-2.5 top-2.5 rounded-full bg-stone-700/90 px-2.5 py-0.5 text-[11px] font-bold text-white">
                    ناموجود
                </span>
            @endunless
        </div>

        <div class="flex flex-1 flex-col justify-between pt-3.5">
            <h3
                class="line-clamp-2 min-h-[2.75rem] break-words text-sm font-bold leading-snug text-stone-800 transition-colors group-hover:text-emerald-700 sm:text-base">
                {{ $product->title }}
            </h3>

            <x-shop.price class="mt-3 border-t border-stone-100 pt-3 text-sm" :price="$product->min_price"
                :regular="$product->min_regular_price" :from="$product->has_variants" />
        </div>
    </a>
</article>

@extends('layouts.app')

@section('title', 'سبد خرید')
@section('robots', 'noindex, nofollow')

@section('content')

    <x-partials.breadcrumb panel="user" page="سبد خرید" :parents="[['url' => route('shop.index'), 'title' => 'فروشگاه']]" />

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-16">

        <h1 class="mb-6 text-2xl font-black text-stone-900">سبد خرید</h1>

        @if ($summary->isEmpty())
            <div class="flex flex-col items-center rounded-3xl border border-stone-100 bg-white px-6 py-14 text-center shadow-sm">
                <span aria-hidden="true"
                    class="flex h-20 w-20 items-center justify-center rounded-full bg-stone-50 text-3xl text-stone-300">
                    <i class="fa fa-cart-shopping"></i>
                </span>
                <h2 class="mt-5 font-bold text-stone-800">سبد خرید شما خالی است</h2>
                <p class="mt-2 text-sm text-stone-500">از فروشگاه محصولات مورد نظرتون رو انتخاب کنید.</p>
                <a href="{{ route('shop.index') }}"
                    class="mt-6 inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-6 py-2.5 text-sm font-medium text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700">
                    رفتن به فروشگاه
                    <i class="fa fa-arrow-left text-xs" aria-hidden="true"></i>
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

                {{-- اقلام --}}
                <section class="space-y-3 lg:col-span-2" aria-label="اقلام سبد خرید">
                    @foreach ($summary->lines as $line)
                        <article
                            class="rounded-2xl border bg-white p-4 shadow-sm {{ $line->isPurchasable() ? 'border-stone-100' : 'border-rose-200' }}">
                            <div class="flex gap-4">
                                <a href="{{ route('shop.product', $line->productSlug) }}"
                                    class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-stone-100 bg-stone-50 p-1 sm:h-24 sm:w-24">
                                    <img src="{{ $line->thumbUrl }}" alt="{{ $line->productTitle }}" loading="lazy"
                                        class="h-full w-full object-contain">
                                </a>

                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('shop.product', $line->productSlug) }}"
                                        class="block font-bold leading-snug text-stone-800 hover:text-emerald-700">{{ $line->productTitle }}</a>

                                    @if ($line->options !== [])
                                        <p class="mt-1 text-sm text-stone-500">
                                            @foreach ($line->options as $option)
                                                <span>{{ $option->attribute }}: {{ $option->value }}</span>@unless ($loop->last)<span class="mx-1">·</span>@endunless
                                            @endforeach
                                        </p>
                                    @endif

                                    <x-shop.price class="mt-2 text-sm" :price="$line->unitPrice" :regular="$line->unitRegularPrice" />

                                    @if ($line->problem)
                                        <p class="mt-2 flex items-start gap-1.5 text-sm font-medium text-rose-600" role="alert">
                                            <i class="fa fa-triangle-exclamation mt-1" aria-hidden="true"></i>
                                            <span>{{ $line->problemMessage() }}</span>
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 pt-3">
                                <form method="POST" action="{{ route('shop.cart.update', $line->cartItemId) }}"
                                    class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <label class="sr-only" for="qty-{{ $line->cartItemId }}">تعداد</label>
                                    <input type="number" id="qty-{{ $line->cartItemId }}" name="quantity"
                                        value="{{ $line->quantity }}" min="0" max="{{ config('shop.cart.max_line_quantity') }}"
                                        inputmode="numeric"
                                        class="w-20 rounded-xl border border-stone-200 px-2 py-2 text-center focus:border-emerald-400 focus:outline-none">
                                    <button type="submit"
                                        class="cursor-pointer rounded-xl bg-stone-100 px-4 py-2 text-sm text-stone-700 transition hover:bg-stone-200">
                                        به‌روزرسانی
                                    </button>
                                </form>

                                <div class="flex items-center gap-4">
                                    <x-shop.money :amount="$line->lineTotal()" class="font-black text-stone-900" />

                                    <form method="POST" action="{{ route('shop.cart.remove', $line->cartItemId) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="حذف {{ $line->productTitle }} از سبد"
                                            class="cursor-pointer text-sm text-rose-500 transition hover:text-rose-700">
                                            <i class="fa fa-trash ml-1" aria-hidden="true"></i>حذف
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </section>

                {{-- خلاصه --}}
                <aside class="lg:col-span-1">
                    <div class="sticky top-24 space-y-3 rounded-2xl border border-stone-100 bg-white p-5 shadow-sm">
                        <h2 class="font-black text-stone-900">خلاصه‌ی سفارش</h2>

                        <dl class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-stone-500">قیمت کالاها ({{ $summary->itemsCount() }} عدد)</dt>
                                <dd><x-shop.money :amount="$totals->subtotal" /></dd>
                            </div>
                            @if ($totals->discountTotal > 0)
                                <div class="flex justify-between text-rose-600">
                                    <dt>تخفیف</dt>
                                    <dd>- <x-shop.money :amount="$totals->discountTotal" /></dd>
                                </div>
                            @endif
                            <div class="flex justify-between">
                                <dt class="text-stone-500">هزینه‌ی ارسال</dt>
                                <dd>
                                    @if ($totals->shippingCost > 0)
                                        <x-shop.money :amount="$totals->shippingCost" />
                                    @else
                                        <span class="font-medium text-emerald-700">رایگان</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>

                        <div class="flex items-center justify-between border-t border-stone-100 pt-3">
                            <span class="font-bold text-stone-800">مبلغ قابل پرداخت</span>
                            <x-shop.money :amount="$totals->total()" class="text-lg font-black text-emerald-700" />
                        </div>

                        @if ($summary->hasProblems())
                            <p class="rounded-xl bg-rose-50 p-3 text-sm text-rose-700">
                                ابتدا اقلام دارای مشکل رو اصلاح یا حذف کنید.
                            </p>
                        @endif

                        @if (! $shopEnabled)
                            <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">فروشگاه موقتاً بسته است.</p>
                        @endif

                        @if ($shopEnabled && ! $summary->hasProblems())
                            <a href="{{ route('shop.checkout.show') }}"
                                class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-6 py-3 font-bold text-white shadow-md shadow-emerald-600/20 transition hover:bg-emerald-700">
                                ادامه و ثبت سفارش
                                <i class="fa fa-arrow-left text-xs" aria-hidden="true"></i>
                            </a>
                        @else
                            <span aria-disabled="true"
                                class="flex w-full cursor-not-allowed items-center justify-center rounded-xl bg-stone-200 px-6 py-3 font-bold text-stone-400">
                                ادامه و ثبت سفارش
                            </span>
                        @endif

                        <a href="{{ route('shop.index') }}" class="block text-center text-sm text-stone-500 hover:text-emerald-700">ادامه‌ی خرید</a>
                    </div>
                </aside>
            </div>
        @endif
    </div>

@endsection

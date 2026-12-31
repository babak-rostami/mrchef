@extends('layouts.app')

@section('title', 'ثبت سفارش')
@section('robots', 'noindex, nofollow')

@section('content')

    <x-partials.breadcrumb panel="user" page="ثبت سفارش" :parents="[['url' => route('shop.index'), 'title' => 'فروشگاه'], ['url' => route('shop.cart.show'), 'title' => 'سبد خرید']]" />

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-16">

        <h1 class="mb-6 text-2xl font-black text-stone-900">ثبت سفارش</h1>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

            <div class="lg:col-span-2">
                @guest
                    {{-- مهمان: ورود از همون مودال سایت؛ بعد از ورود موفق صفحه رفرش میشه و سبد حفظ شده --}}
                    <section class="flex flex-col items-center rounded-3xl border border-stone-100 bg-white px-6 py-12 text-center shadow-sm">
                        <span aria-hidden="true"
                            class="flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-2xl text-emerald-600">
                            <i class="fa fa-user-lock"></i>
                        </span>
                        <h2 class="mt-5 font-bold text-stone-800">برای ثبت سفارش وارد شوید</h2>
                        <p class="mt-2 max-w-sm text-sm leading-7 text-stone-500">
                            با ورود یا عضویت، سبد خرید شما همین‌طور که هست حفظ میشه و به ثبت سفارش برمی‌گردید.
                        </p>
                        <button type="button" onclick="openModal('user-login')"
                            class="mt-6 cursor-pointer rounded-xl bg-emerald-600 px-8 py-3 font-bold text-white shadow-md shadow-emerald-600/20 transition hover:bg-emerald-700">
                            ورود / عضویت
                        </button>
                    </section>
                @else
                    <form id="shop-checkout-form" method="POST" action="{{ route('shop.checkout.store') }}" novalidate
                        class="space-y-5 rounded-3xl border border-stone-100 bg-white p-5 shadow-sm md:p-7">
                        @csrf
                        <input type="hidden" name="checkout_token" value="{{ old('checkout_token', $checkoutToken) }}">

                        <h2 class="font-black text-stone-900">اطلاعات تحویل</h2>

                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <x-form.edit.input name="recipient_name" id="recipient_name" title="نام و نام خانوادگی گیرنده"
                                placeholder="مثال: علی محمدی" :required="true" :roles="['min-len' => 3, 'max-len' => 100]"
                                :value="old('recipient_name', $user->name)" />

                            <x-form.edit.input name="recipient_mobile" id="recipient_mobile" title="شماره موبایل"
                                placeholder="09123456789" :required="true" msg="برای هماهنگی ارسال استفاده میشه"
                                :roles="['max-len' => 14]" :value="old('recipient_mobile', $user->phone)" />
                        </div>

                        <x-form.edit.textarea name="address" id="address" title="آدرس کامل" :required="true"
                            placeholder="استان، شهر، خیابان، پلاک، واحد..." msg="آدرس رو کامل بنویسید (حداقل ۱۵ کاراکتر)"
                            :roles="['min-len' => 15, 'max-len' => 600]" :value="old('address')" />

                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <x-form.edit.input name="postal_code" id="postal_code" title="کد پستی (اختیاری)"
                                placeholder="۱۰ رقم" :roles="['max-len' => 10]" :value="old('postal_code')" />
                        </div>

                        <x-form.edit.textarea name="customer_note" id="customer_note" title="توضیحات سفارش (اختیاری)"
                            placeholder="اگه نکته‌ای برای ارسال دارید اینجا بنویسید" :roles="['max-len' => 500]"
                            :value="old('customer_note')" />

                        @if (filled($shippingTerms))
                            <div class="flex items-start gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4 text-sm leading-7 text-emerald-900">
                                <i class="fa fa-truck-fast mt-1" aria-hidden="true"></i>
                                <p class="whitespace-pre-line">{{ $shippingTerms }}</p>
                            </div>
                        @endif

                        <div class="pt-2">
                            <button id="bf-submit-btn" type="submit" @disabled(! $shopEnabled || $summary->hasProblems())
                                class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-emerald-600 px-6 py-3 font-bold text-white shadow-md shadow-emerald-600/20 transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-stone-300 disabled:shadow-none">
                                ثبت سفارش و پرداخت
                                <i class="fa fa-arrow-left text-xs" aria-hidden="true"></i>
                            </button>
                            <p class="mt-3 text-center text-xs text-stone-400">بعد از ثبت سفارش به درگاه امن پرداخت منتقل میشید.</p>
                        </div>
                    </form>
                @endguest
            </div>

            {{-- خلاصه‌ی سبد --}}
            <aside class="lg:col-span-1">
                <div class="sticky top-24 space-y-3 rounded-2xl border border-stone-100 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <h2 class="font-black text-stone-900">سفارش شما</h2>
                        <a href="{{ route('shop.cart.show') }}" class="text-xs text-emerald-700 hover:underline">ویرایش سبد</a>
                    </div>

                    <ul class="divide-y divide-stone-100">
                        @foreach ($summary->lines as $line)
                            <li class="flex items-center gap-3 py-3">
                                <img src="{{ $line->thumbUrl }}" alt="" loading="lazy"
                                    class="h-14 w-14 shrink-0 rounded-lg border border-stone-100 bg-stone-50 object-contain p-0.5">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-bold text-stone-800">{{ $line->productTitle }}</p>
                                    @if ($line->options !== [])
                                        <p class="truncate text-xs text-stone-500">
                                            {{ collect($line->options)->map(fn ($option) => $option->attribute . ': ' . $option->value)->implode(' · ') }}
                                        </p>
                                    @endif
                                    <p class="mt-0.5 text-xs text-stone-500">{{ $line->quantity }} عدد</p>
                                    @if ($line->problem)
                                        <p class="mt-1 text-xs font-medium text-rose-600" role="alert">{{ $line->problemMessage() }}</p>
                                    @endif
                                </div>
                                <x-shop.money :amount="$line->lineTotal()" class="shrink-0 text-sm font-bold" />
                            </li>
                        @endforeach
                    </ul>

                    <dl class="space-y-2 border-t border-stone-100 pt-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-stone-500">قیمت کالاها</dt>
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
                            بعضی اقلام مشکل دارن؛ <a href="{{ route('shop.cart.show') }}" class="font-bold underline">سبد خرید</a> رو اصلاح کنید.
                        </p>
                    @endif
                </div>
            </aside>
        </div>
    </div>

@endsection

@auth
    @push('scripts')
        @vite(['resources/js/shop/checkout.js'])
    @endpush
@endauth

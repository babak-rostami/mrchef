@extends('dashboard.layout')

@section('title', 'سفارش ' . $order->order_number)
@section('dashboard-title', 'سفارش #' . $order->order_number)

@section('dashboard-content')

    <div class="space-y-5">

        {{-- وضعیت --}}
        <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm" aria-label="وضعیت سفارش">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    @include('components.helper.badge', ['title' => $order->status->label(), 'class' => $order->status->badge()])
                    @include('components.helper.badge', ['title' => $order->payment_status->label(), 'class' => $order->payment_status->badge()])
                </div>
                <span class="text-xs text-gray-400">ثبت‌شده در {{ jdate($order->created_at)->format('Y/m/d H:i') }}</span>
            </div>

            <x-shop.order-timeline :order="$order" />
        </section>

        {{-- کد رهگیری (فقط بعد از ارسال) --}}
        @if ($order->status === \App\Enums\Shop\OrderStatus::Shipped)
            <section class="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-5" aria-label="اطلاعات ارسال">
                <div class="flex items-start gap-3">
                    <span aria-hidden="true"
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-emerald-600 shadow-sm">
                        <i class="fa fa-truck-fast"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="font-bold text-emerald-900">سفارش شما ارسال شد</p>
                        @if ($order->shipped_at)
                            <p class="mt-1 text-xs text-emerald-800">تاریخ ارسال: {{ jdate($order->shipped_at)->format('Y/m/d') }}</p>
                        @endif

                        @if (filled($order->tracking_code))
                            <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                                <input type="text" readonly dir="ltr" value="{{ $order->tracking_code }}" data-tracking-input
                                    aria-label="کد رهگیری"
                                    class="min-w-0 flex-1 rounded-xl border border-emerald-200 bg-white px-3 py-2.5 text-left font-mono text-sm focus:outline-none">
                                <button type="button" data-copy-btn
                                    class="inline-flex shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-white px-5 py-2.5 text-sm text-emerald-800 transition hover:bg-emerald-100">
                                    <i class="fa fa-copy" aria-hidden="true"></i>
                                    <span data-copy-label>کپی کد رهگیری</span>
                                </button>
                            </div>
                        @else
                            <p class="mt-2 text-sm text-emerald-800">کد رهگیری برای این مرسوله ثبت نشده است.</p>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        {{-- پرداخت (فقط وقتی سفارش هنوز قابل پرداخته) --}}
        @if ($payable)
            <section class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50/80 p-5 sm:flex-row sm:items-center">
                <div class="flex-1">
                    <p class="font-bold text-amber-900">پرداخت این سفارش هنوز انجام نشده</p>
                    <p class="mt-1 text-sm text-amber-800">
                        کالاها تا {{ jdate($order->reserved_until)->format('H:i') }} برای شما رزرو شده‌اند.
                    </p>
                </div>
                <form method="POST" action="{{ route('shop.payment.start', $order) }}"
                    onsubmit="this.querySelector('button').disabled = true">
                    @csrf
                    <button type="submit"
                        class="w-full cursor-pointer rounded-xl bg-amber-500 px-8 py-2.5 font-bold text-white transition hover:bg-amber-600 disabled:opacity-60">
                        پرداخت سفارش
                    </button>
                </form>
            </section>
        @elseif ($order->isPayable())
            <section class="rounded-2xl border border-gray-200 bg-gray-50 p-5 text-sm text-gray-600">
                مهلت پرداخت این سفارش تمام شده است؛ اگه هنوز به این کالاها نیاز دارید، دوباره از فروشگاه سفارش بدید.
            </section>
        @endif

        {{-- اقلام --}}
        <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm" aria-label="اقلام سفارش">
            <h2 class="mb-3 font-black text-gray-800">اقلام سفارش</h2>
            <ul class="divide-y divide-gray-100">
                @foreach ($order->items as $item)
                    <li class="flex items-center gap-3 py-3">
                        <img src="{{ $item->thumb_url }}" alt="" loading="lazy"
                            class="h-16 w-16 shrink-0 rounded-xl border border-gray-100 bg-gray-50 object-contain p-1">
                        <div class="min-w-0 flex-1">
                            <p class="font-bold leading-snug text-gray-800">{{ $item->product_title }}</p>
                            @if ($item->options() !== [])
                                <p class="mt-0.5 text-xs text-gray-500">
                                    {{ collect($item->options())->map(fn ($option) => $option->attribute . ': ' . $option->value)->implode(' · ') }}
                                </p>
                            @endif
                            <p class="mt-1 text-xs text-gray-500">
                                {{ $item->quantity }} × <x-shop.money :amount="$item->unit_price" />
                            </p>
                        </div>
                        <x-shop.money :amount="$item->line_total" class="shrink-0 font-bold text-gray-800" />
                    </li>
                @endforeach
            </ul>

            <dl class="mt-3 space-y-2 border-t border-gray-100 pt-3 text-sm">
                <div class="flex justify-between">
                    <dt class="text-gray-500">قیمت کالاها</dt>
                    <dd><x-shop.money :amount="$order->subtotal" /></dd>
                </div>
                @if ($order->discount_total > 0)
                    <div class="flex justify-between text-rose-600">
                        <dt>تخفیف</dt>
                        <dd>- <x-shop.money :amount="$order->discount_total" /></dd>
                    </div>
                @endif
                <div class="flex justify-between">
                    <dt class="text-gray-500">هزینه‌ی ارسال</dt>
                    <dd>
                        @if ($order->shipping_cost > 0)
                            <x-shop.money :amount="$order->shipping_cost" />
                        @else
                            <span class="font-medium text-emerald-700">رایگان</span>
                        @endif
                    </dd>
                </div>
                <div class="flex justify-between border-t border-gray-100 pt-3 text-base">
                    <dt class="font-bold text-gray-800">مبلغ کل</dt>
                    <dd><x-shop.money :amount="$order->total" class="font-black text-emerald-700" /></dd>
                </div>
            </dl>
        </section>

        {{-- تحویل --}}
        <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm" aria-label="اطلاعات تحویل">
            <h2 class="mb-3 font-black text-gray-800">اطلاعات تحویل</h2>
            <dl class="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-gray-500">گیرنده</dt>
                    <dd class="mt-1 font-medium">{{ $order->recipient_name }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">موبایل</dt>
                    <dd class="mt-1 font-medium" dir="ltr" style="text-align: right">{{ $order->recipient_mobile }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-gray-500">آدرس</dt>
                    <dd class="mt-1 whitespace-pre-line break-words leading-7">{{ $order->address }}</dd>
                </div>
                @if (filled($order->postal_code))
                    <div>
                        <dt class="text-gray-500">کد پستی</dt>
                        <dd class="mt-1 font-medium" dir="ltr" style="text-align: right">{{ $order->postal_code }}</dd>
                    </div>
                @endif
                @if (filled($order->customer_note))
                    <div class="sm:col-span-2">
                        <dt class="text-gray-500">توضیحات شما</dt>
                        <dd class="mt-1 whitespace-pre-line break-words leading-7">{{ $order->customer_note }}</dd>
                    </div>
                @endif
            </dl>
        </section>

        <a href="{{ route('dashboard.orders.index') }}" class="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-emerald-700">
            <i class="fa fa-arrow-right text-xs" aria-hidden="true"></i>
            بازگشت به سفارش‌ها
        </a>
    </div>

@endsection

@push('scripts')
    @vite(['resources/js/shop/order.js'])
@endpush

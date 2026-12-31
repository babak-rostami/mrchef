@extends('layouts.app')

@section('title', 'سفارش ' . $order->order_number)

@section('content')

    @php
        $destructive = [\App\Enums\Shop\OrderStatus::Cancelled, \App\Enums\Shop\OrderStatus::Returned];
        $regularNext = array_values(array_filter($nextStatuses, fn ($status) => ! in_array($status, $destructive, true)));
        $destructiveNext = array_values(array_filter($nextStatuses, fn ($status) => in_array($status, $destructive, true)));
        $disableOnSubmit = "this.querySelector('button[type=submit]').disabled = true";
    @endphp

    <x-partials.breadcrumb panel="admin" page="سفارش {{ $order->order_number }}" :parents="[['url' => route('admin.shop.orders.index'), 'title' => 'سفارش‌های فروشگاه']]" />

    @include('admin.shop.partials.nav')

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-20 space-y-6">

        {{-- سرتیتر --}}
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <h3 class="text-xl font-bold">سفارش <span dir="ltr">#{{ $order->order_number }}</span></h3>
                @include('components.helper.badge', ['title' => $order->status->label(), 'class' => $order->status->badge()])
                @include('components.helper.badge', ['title' => $order->payment_status->label(), 'class' => $order->payment_status->badge()])
            </div>
            <span class="text-sm text-gray-500">ثبت‌شده در {{ jdate($order->created_at)->format('Y/m/d H:i') }}</span>
        </header>

        {{-- هشدارهای نیازمند بررسی --}}
        @if ($reviewReasons !== [])
            <section class="rounded-2xl border border-red-200 bg-red-50 p-5" role="alert" aria-label="نیازمند بررسی">
                <ul class="space-y-3">
                    @foreach ($reviewReasons as $reason)
                        <li class="flex items-start gap-3 text-red-900">
                            <i class="fa fa-triangle-exclamation mt-1 text-red-500" aria-hidden="true"></i>
                            <div>
                                <p class="font-bold">{{ $reason->label() }}</p>
                                <p class="mt-1 text-sm leading-7">{{ $reason->hint() }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <form method="POST" action="{{ route('admin.shop.orders.review.resolve', $order->order_number) }}"
                    onsubmit="{{ $disableOnSubmit }}" class="mt-4 border-t border-red-200 pt-4">
                    @csrf
                    <button type="submit"
                        class="cursor-pointer rounded-xl bg-red-600 px-5 py-2 text-sm font-medium text-white transition hover:bg-red-700 disabled:opacity-60">
                        <i class="fa fa-check ml-1" aria-hidden="true"></i>
                        رسیدگی شد (خروج از صف بررسی)
                    </button>
                    <span class="mr-3 text-xs text-red-800">بعد از انجام کار (مثلاً بازگشت وجه) بزنید؛ با هشدار تازه دوباره برمی‌گرده.</span>
                </form>
            </section>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

            {{-- ستون اصلی --}}
            <div class="space-y-6 lg:col-span-2">

                {{-- اقلام --}}
                <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm" aria-label="اقلام سفارش">
                    <h4 class="mb-3 font-black text-gray-800">اقلام سفارش</h4>

                    <ul class="divide-y divide-gray-100">
                        @foreach ($order->items as $item)
                            <li class="flex items-center gap-3 py-3">
                                <img src="{{ $item->thumb_url }}" alt="" loading="lazy"
                                    class="h-14 w-14 shrink-0 rounded-xl border border-gray-100 bg-gray-50 object-contain p-1">
                                <div class="min-w-0 flex-1">
                                    @if ($item->product_id)
                                        <a href="{{ route('admin.shop.products.edit', $item->product_id) }}" class="font-bold leading-snug text-gray-800 hover:text-blue-600">{{ $item->product_title }}</a>
                                    @else
                                        <p class="font-bold leading-snug text-gray-800">{{ $item->product_title }}</p>
                                    @endif
                                    @if ($item->options() !== [])
                                        <p class="mt-0.5 text-xs text-gray-500">
                                            {{ collect($item->options())->map(fn ($option) => $option->attribute . ': ' . $option->value)->implode(' · ') }}
                                        </p>
                                    @endif
                                    @if (filled($item->sku))
                                        <p class="mt-0.5 text-xs text-gray-400" dir="ltr" style="text-align: right">{{ $item->sku }}</p>
                                    @endif
                                    <p class="mt-1 text-xs text-gray-500">{{ $item->quantity }} × <x-shop.money :amount="$item->unit_price" /></p>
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
                            <dd><x-shop.money :amount="$order->shipping_cost" /></dd>
                        </div>
                        <div class="flex justify-between border-t border-gray-100 pt-3 text-base">
                            <dt class="font-bold">مبلغ کل</dt>
                            <dd><x-shop.money :amount="$order->total" class="font-black text-emerald-700" /></dd>
                        </div>
                    </dl>
                </section>

                {{-- پرداخت‌ها --}}
                <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm" aria-label="پرداخت‌ها">
                    <h4 class="mb-3 font-black text-gray-800">تلاش‌های پرداخت</h4>

                    @if ($order->payments->isEmpty())
                        <p class="text-sm text-gray-500">هنوز پرداختی شروع نشده است.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse text-sm">
                                <thead class="bg-gray-50 text-right">
                                    <tr>
                                        <th class="p-3">زمان</th>
                                        <th class="p-3">وضعیت</th>
                                        <th class="p-3">مبلغ</th>
                                        <th class="p-3">کد پیگیری</th>
                                        <th class="p-3">کارت</th>
                                        <th class="p-3">Authority</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($order->payments as $payment)
                                        @php
                                            $isExtra = $payment->status === \App\Enums\Shop\PaymentStatus::Paid && $payment->order_paid_key === null;
                                        @endphp
                                        <tr class="border-b border-gray-100 {{ $isExtra ? 'bg-red-50/60' : '' }}">
                                            <td class="whitespace-nowrap p-3 text-gray-600">{{ jdate($payment->paid_at ?? $payment->created_at)->format('Y/m/d H:i') }}</td>
                                            <td class="p-3">
                                                @include('components.helper.badge', ['title' => $payment->status->label(), 'class' => $payment->status->badge()])
                                                @if ($isExtra)
                                                    <span class="mt-1 block text-xs font-bold text-red-600">پرداخت اضافه</span>
                                                @endif
                                                @if ($payment->status === \App\Enums\Shop\PaymentStatus::Failed && filled($payment->error_message))
                                                    <span class="mt-1 block text-xs text-gray-500">{{ $payment->error_message }}</span>
                                                @endif
                                            </td>
                                            <td class="whitespace-nowrap p-3"><x-shop.money :amount="$payment->amount" /></td>
                                            <td class="p-3" dir="ltr" style="text-align: right">{{ $payment->ref_id ?: '—' }}</td>
                                            <td class="p-3" dir="ltr" style="text-align: right">{{ $payment->card_pan ?: '—' }}</td>
                                            <td class="max-w-[10rem] truncate p-3 text-xs text-gray-400" dir="ltr" style="text-align: right" title="{{ $payment->authority }}">{{ $payment->authority }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>

                {{-- تاریخچه --}}
                <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm" aria-label="تاریخچه وضعیت‌ها">
                    <h4 class="mb-3 font-black text-gray-800">تاریخچه‌ی وضعیت‌ها</h4>

                    <ol class="space-y-4">
                        @forelse ($order->histories as $history)
                            <li class="flex gap-3">
                                <span aria-hidden="true" class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-gray-300"></span>
                                <div class="min-w-0 flex-1 text-sm">
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                        <span class="font-bold text-gray-800">
                                            @if ($history->from_status && $history->from_status !== $history->to_status)
                                                {{ $history->from_status->label() }} ← {{ $history->to_status->label() }}
                                            @else
                                                {{ $history->to_status->label() }}
                                            @endif
                                        </span>
                                        <span class="text-xs text-gray-400">{{ jdate($history->created_at)->format('Y/m/d H:i') }}</span>
                                        <span class="text-xs text-gray-500">{{ $history->actor?->name ?? 'سیستم' }}</span>
                                    </div>
                                    @if (filled($history->note))
                                        <p class="mt-1 leading-7 text-gray-600">{{ $history->note }}</p>
                                    @endif
                                </div>
                            </li>
                        @empty
                            <li class="text-sm text-gray-500">تاریخچه‌ای ثبت نشده است.</li>
                        @endforelse
                    </ol>
                </section>
            </div>

            {{-- ستون کناری --}}
            <aside class="space-y-6 lg:col-span-1">

                {{-- عملیات --}}
                @if ($regularNext !== [] || $destructiveNext !== [] || $canShip || $order->status === \App\Enums\Shop\OrderStatus::Shipped)
                    <section class="space-y-4 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm" aria-label="عملیات">
                        <h4 class="font-black text-gray-800">عملیات</h4>

                        @if ($regularNext !== [])
                            <form method="POST" action="{{ route('admin.shop.orders.status', $order->order_number) }}"
                                onsubmit="{{ $disableOnSubmit }}" class="space-y-2">
                                @csrf
                                <label for="order-status" class="text-sm font-medium text-gray-700">تغییر وضعیت</label>
                                <select id="order-status" name="status"
                                    class="w-full rounded-lg border bg-white px-3 py-2 focus:outline-none focus:ring focus:border-blue-400">
                                    @foreach ($regularNext as $status)
                                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                                <button type="submit"
                                    class="w-full cursor-pointer rounded-xl bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700 disabled:opacity-60">
                                    ثبت وضعیت
                                </button>
                            </form>
                        @endif

                        @if ($canShip)
                            <form method="POST" action="{{ route('admin.shop.orders.ship', $order->order_number) }}"
                                onsubmit="{{ $disableOnSubmit }}" class="space-y-2 {{ $regularNext !== [] ? 'border-t border-gray-100 pt-4' : '' }}">
                                @csrf
                                <label for="ship-tracking" class="text-sm font-medium text-gray-700">ثبت ارسال</label>
                                <input type="text" id="ship-tracking" name="tracking_code" dir="ltr" maxlength="40"
                                    value="{{ old('tracking_code') }}" placeholder="کد رهگیری (اختیاری)"
                                    class="w-full rounded-lg border px-3 py-2 text-left focus:outline-none focus:ring focus:border-blue-400">
                                <button type="submit"
                                    class="w-full cursor-pointer rounded-xl bg-emerald-600 px-4 py-2 text-white transition hover:bg-emerald-700 disabled:opacity-60">
                                    <i class="fa fa-truck-fast ml-1" aria-hidden="true"></i>
                                    ثبت ارسال سفارش
                                </button>
                                <p class="text-xs text-gray-500">بعد از ارسال، وضعیت «ارسال شده» نهایی است و مشتری اطلاع می‌گیره.</p>
                            </form>
                        @endif

                        @if ($order->status === \App\Enums\Shop\OrderStatus::Shipped)
                            <form method="POST" action="{{ route('admin.shop.orders.tracking', $order->order_number) }}"
                                onsubmit="{{ $disableOnSubmit }}" class="space-y-2">
                                @csrf
                                @method('PUT')
                                <label for="edit-tracking" class="text-sm font-medium text-gray-700">کد رهگیری</label>
                                <input type="text" id="edit-tracking" name="tracking_code" dir="ltr" maxlength="40"
                                    value="{{ old('tracking_code', $order->tracking_code) }}" placeholder="خالی = حذف کد رهگیری"
                                    class="w-full rounded-lg border px-3 py-2 text-left focus:outline-none focus:ring focus:border-blue-400">
                                <button type="submit"
                                    class="w-full cursor-pointer rounded-xl bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700 disabled:opacity-60">
                                    ذخیره‌ی کد رهگیری
                                </button>
                                @if ($order->shipped_at)
                                    <p class="text-xs text-gray-500">ارسال‌شده در {{ jdate($order->shipped_at)->format('Y/m/d H:i') }}</p>
                                @endif
                            </form>
                        @endif

                        @foreach ($destructiveNext as $status)
                            <button type="button" onclick="openModal('order-{{ $status->value }}')"
                                class="w-full cursor-pointer rounded-xl border border-red-200 px-4 py-2 text-red-600 transition hover:bg-red-50">
                                {{ $status === \App\Enums\Shop\OrderStatus::Cancelled ? 'لغو سفارش' : 'ثبت مرجوعی' }}
                            </button>

                            <x-modal id="order-{{ $status->value }}">
                                <h2 class="mb-3 text-xl font-bold">{{ $status === \App\Enums\Shop\OrderStatus::Cancelled ? 'لغو سفارش' : 'ثبت مرجوعی' }}</h2>

                                <form method="POST" action="{{ route('admin.shop.orders.status', $order->order_number) }}"
                                    onsubmit="{{ $disableOnSubmit }}">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $status->value }}">

                                    <div class="mb-4 mt-2 flex flex-col">
                                        <span class="font-bold text-red-600">هشدار</span>
                                        <span>
                                            @if ($status === \App\Enums\Shop\OrderStatus::Cancelled)
                                                مطمئنید می‌خواهید سفارش {{ $order->order_number }} لغو شود؟ موجودی رزروشده یا کم‌شده‌ی کالاها به انبار برمی‌گرده.
                                            @else
                                                مطمئنید می‌خواهید سفارش {{ $order->order_number }} به‌عنوان مرجوع‌شده ثبت شود؟
                                            @endif
                                        </span>
                                    </div>

                                    <div class="flex">
                                        <button type="button" onclick="closeModal('order-{{ $status->value }}')"
                                            class="cursor-pointer rounded bg-gray-400 px-4 py-2 text-white hover:bg-gray-500">انصراف</button>
                                        <button type="submit"
                                            class="mr-2 cursor-pointer rounded bg-red-600 px-4 py-2 text-white hover:bg-red-400 disabled:opacity-60">بله، ثبت شود</button>
                                    </div>
                                </form>
                            </x-modal>
                        @endforeach
                    </section>
                @else
                    <section class="rounded-2xl border border-gray-100 bg-gray-50 p-5 text-sm text-gray-500">
                        وضعیت این سفارش نهایی است و عملیاتی برای آن وجود ندارد.
                    </section>
                @endif

                {{-- مشتری و تحویل --}}
                <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm" aria-label="مشتری و تحویل">
                    <h4 class="mb-3 font-black text-gray-800">مشتری و تحویل</h4>

                    <dl class="space-y-3 text-sm">
                        @if ($order->user)
                            <div>
                                <dt class="text-gray-500">حساب کاربری</dt>
                                <dd class="mt-1">
                                    <a href="{{ route('admin.users.show', $order->user->id) }}" class="font-medium text-blue-600 hover:underline">{{ $order->user->name }}</a>
                                    <span class="text-xs text-gray-400" dir="ltr">{{ '@' . $order->user->username }}</span>
                                </dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-gray-500">گیرنده</dt>
                            <dd class="mt-1 font-medium">{{ $order->recipient_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">موبایل</dt>
                            <dd class="mt-1 font-medium" dir="ltr" style="text-align: right"><a href="tel:{{ $order->recipient_mobile }}">{{ $order->recipient_mobile }}</a></dd>
                        </div>
                        <div>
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
                            <div>
                                <dt class="text-gray-500">توضیحات مشتری</dt>
                                <dd class="mt-1 whitespace-pre-line break-words leading-7">{{ $order->customer_note }}</dd>
                            </div>
                        @endif
                    </dl>
                </section>

                {{-- یادداشت داخلی --}}
                <section id="notes" class="rounded-2xl border border-amber-100 bg-amber-50/50 p-5" aria-label="یادداشت داخلی">
                    <h4 class="font-black text-gray-800">یادداشت داخلی</h4>
                    <p class="mb-3 mt-1 text-xs text-gray-500">فقط ادمین‌ها می‌بینند؛ به مشتری نشان داده نمیشه.</p>

                    <form method="POST" action="{{ route('admin.shop.orders.notes.store', $order->order_number) }}"
                        onsubmit="{{ $disableOnSubmit }}" class="space-y-2">
                        @csrf
                        <label class="sr-only" for="note-body">متن یادداشت</label>
                        <textarea id="note-body" name="body" rows="3" maxlength="1000" required
                            class="w-full rounded-lg border bg-white px-3 py-2 focus:outline-none focus:ring focus:border-blue-400"
                            placeholder="مثلاً: با مشتری تماس گرفته شد...">{{ old('body') }}</textarea>
                        <button type="submit"
                            class="w-full cursor-pointer rounded-xl bg-amber-500 px-4 py-2 text-white transition hover:bg-amber-600 disabled:opacity-60">
                            افزودن یادداشت
                        </button>
                    </form>

                    <ul class="mt-4 space-y-3">
                        @forelse ($order->notes as $note)
                            <li class="rounded-xl bg-white p-3 text-sm shadow-sm">
                                <p class="whitespace-pre-line break-words leading-7">{{ $note->body }}</p>
                                <p class="mt-2 text-xs text-gray-400">
                                    {{ $note->author?->name ?? 'ادمین حذف‌شده' }} · {{ jdate($note->created_at)->format('Y/m/d H:i') }}
                                </p>
                            </li>
                        @empty
                            <li class="text-sm text-gray-500">هنوز یادداشتی ثبت نشده.</li>
                        @endforelse
                    </ul>
                </section>
            </aside>
        </div>
    </div>

@endsection

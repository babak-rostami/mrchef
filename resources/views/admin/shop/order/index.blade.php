@extends('layouts.app')

@section('title', 'سفارش‌های فروشگاه')

@section('content')

    <x-partials.breadcrumb panel="admin" page="سفارش‌های فروشگاه" />

    @include('admin.shop.partials.nav')

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-20">

        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <h3 class="text-xl font-bold">سفارش‌های فروشگاه</h3>

            <div class="flex flex-wrap items-center gap-2 text-sm">
                <a href="{{ route('admin.shop.orders.index', ['review' => \App\Services\Shop\OrderAdminService::REVIEW_ANY]) }}"
                    class="flex items-center gap-2 px-4 py-2 rounded-xl bg-red-100 text-red-800 hover:bg-red-200 transition">
                    نیازمند بررسی
                    <span class="bg-red-500 text-white rounded-full min-w-6 h-6 px-2 flex items-center justify-center text-xs font-bold">{{ $counts['needs_review'] }}</span>
                </a>
                <a href="{{ route('admin.shop.orders.index', ['status' => \App\Enums\Shop\OrderStatus::Paid->value]) }}"
                    class="flex items-center gap-2 px-4 py-2 rounded-xl bg-amber-100 text-amber-800 hover:bg-amber-200 transition">
                    در انتظار پردازش
                    <span class="bg-amber-500 text-white rounded-full min-w-6 h-6 px-2 flex items-center justify-center text-xs font-bold">{{ $counts['to_process'] }}</span>
                </a>
            </div>
        </div>

        {{-- جستجو و فیلتر: GET (قابل اشتراک‌گذاری، سازگار با صفحه‌بندی) --}}
        <form method="GET" action="{{ route('admin.shop.orders.index') }}"
            class="bg-gray-50 rounded-2xl p-4 mb-6 grid grid-cols-1 md:grid-cols-4 gap-3">

            <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100"
                placeholder="شماره سفارش، نام گیرنده، موبایل یا کد رهگیری..." aria-label="جستجو"
                class="md:col-span-4 w-full border rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring focus:border-blue-400">

            <select name="status" aria-label="وضعیت سفارش"
                class="w-full border rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring focus:border-blue-400">
                <option value="">همه‌ی وضعیت‌ها</option>
                @foreach (\App\Enums\Shop\OrderStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>

            <select name="payment" aria-label="وضعیت پرداخت"
                class="w-full border rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring focus:border-blue-400">
                <option value="">همه‌ی وضعیت‌های پرداخت</option>
                @foreach (\App\Enums\Shop\OrderPaymentStatus::cases() as $payment)
                    <option value="{{ $payment->value }}" @selected($filters['payment'] === $payment->value)>{{ $payment->label() }}</option>
                @endforeach
            </select>

            <select name="review" aria-label="نیازمند بررسی"
                class="md:col-span-2 w-full border rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring focus:border-blue-400">
                <option value="">همه (با و بدون هشدار)</option>
                <option value="{{ \App\Services\Shop\OrderAdminService::REVIEW_ANY }}" @selected($filters['review'] === \App\Services\Shop\OrderAdminService::REVIEW_ANY)>همه‌ی موارد نیازمند بررسی</option>
                @foreach (\App\Enums\Shop\ReviewReason::cases() as $reason)
                    <option value="{{ $reason->value }}" @selected($filters['review'] === $reason->value)>{{ $reason->label() }}</option>
                @endforeach
            </select>

            <div class="md:col-span-4 flex flex-wrap items-center gap-3">
                <button type="submit"
                    class="px-5 py-2 bg-blue-600 text-white rounded-xl shadow hover:bg-blue-700 cursor-pointer">
                    <i class="fa fa-search ml-1" aria-hidden="true"></i>
                    اعمال فیلتر
                </button>

                @if (collect($filters)->contains(fn ($value) => $value !== ''))
                    <a href="{{ route('admin.shop.orders.index') }}" class="text-gray-500 hover:text-gray-800 text-sm">پاک کردن فیلترها</a>
                @endif

                <span class="text-sm text-gray-500 mr-auto">{{ $orders->total() }} سفارش</span>
            </div>
        </form>

        @if ($orders->isEmpty())
            <div class="flex flex-col items-center py-10 mb-32">
                <img src="{{ config('images.ftp_path') . '/files/icon/empty-list.png' }}" class="w-28 mb-3 opacity-70" alt="">
                <h5 class="text-gray-500">سفارشی با این مشخصات پیدا نشد</h5>
            </div>
        @else
            <div class="w-full border-2 border-gray-100 rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <thead class="bg-gray-100 text-right">
                            <tr>
                                <th class="p-4">سفارش</th>
                                <th class="p-4">گیرنده</th>
                                <th class="p-4">وضعیت</th>
                                <th class="p-4">پرداخت</th>
                                <th class="p-4">مبلغ</th>
                                <th class="p-4">تاریخ</th>
                                <th class="p-4">#</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                @php
                                    $reasons = $order->reviewReasons();
                                @endphp
                                <tr class="border-b-2 border-b-gray-100 hover:bg-gray-50 {{ $reasons !== [] ? 'bg-red-50/40' : '' }}">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <a href="{{ route('admin.shop.orders.show', $order->order_number) }}" class="font-bold text-blue-600 hover:underline" dir="ltr">#{{ $order->order_number }}</a>
                                        <div class="text-xs text-gray-500 mt-1">{{ (int) $order->items_quantity }} عدد کالا</div>
                                    </td>

                                    <td class="px-4 py-3">
                                        <div class="font-medium">{{ $order->recipient_name }}</div>
                                        <div class="text-xs text-gray-500" dir="ltr" style="text-align: right">{{ $order->recipient_mobile }}</div>
                                    </td>

                                    <td class="px-4 py-3">
                                        @include('components.helper.badge', ['title' => $order->status->label(), 'class' => $order->status->badge()])
                                        @foreach ($reasons as $reason)
                                            <div class="mt-1">
                                                <span class="inline-flex items-center gap-1 rounded-full bg-red-100 text-red-700 text-xs font-bold px-2.5 py-0.5">
                                                    <i class="fa fa-triangle-exclamation text-[10px]" aria-hidden="true"></i>{{ $reason->label() }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </td>

                                    <td class="px-4 py-3">
                                        @include('components.helper.badge', ['title' => $order->payment_status->label(), 'class' => $order->payment_status->badge()])
                                    </td>

                                    <td class="px-4 py-3 whitespace-nowrap font-bold"><x-shop.money :amount="$order->total" /></td>

                                    <td class="px-4 py-3 whitespace-nowrap text-gray-600">{{ jdate($order->created_at)->format('Y/m/d H:i') }}</td>

                                    <td class="px-4 py-3">
                                        <a href="{{ route('admin.shop.orders.show', $order->order_number) }}"
                                            class="text-gray-500 hover:text-gray-800 flex items-center gap-1 whitespace-nowrap">
                                            <i class="fa fa-eye" aria-hidden="true"></i>
                                            <span class="hidden md:inline">مشاهده</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-6">
                {{ $orders->links('dashboard.partials.pagination') }}
            </div>
        @endif
    </div>

@endsection

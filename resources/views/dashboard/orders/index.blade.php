@extends('dashboard.layout')

@section('title', 'سفارش‌های من')
@section('dashboard-title', 'سفارش‌های من')

@section('dashboard-content')

    @if ($orders->isEmpty())
        <div class="flex flex-col items-center rounded-2xl border border-gray-100 bg-white px-6 py-12 text-center shadow-sm">
            <span aria-hidden="true"
                class="flex h-20 w-20 items-center justify-center rounded-full bg-gray-50 text-3xl text-gray-300 ring-8 ring-gray-50/50">
                <i class="fa fa-box-open"></i>
            </span>
            <h2 class="mt-5 font-bold text-gray-800">هنوز سفارشی ثبت نکرده‌اید</h2>
            <p class="mt-2 max-w-sm text-sm leading-relaxed text-gray-500">از فروشگاه محصولات مورد نظرتون رو انتخاب کنید.</p>
            <a href="{{ route('shop.index') }}"
                class="mt-6 inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-6 py-2.5 text-sm font-medium text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700">
                رفتن به فروشگاه
                <i class="fa fa-arrow-left text-xs" aria-hidden="true"></i>
            </a>
        </div>
    @else
        <ul class="space-y-3">
            @foreach ($orders as $order)
                <li>
                    <a href="{{ route('dashboard.orders.show', $order) }}"
                        class="block rounded-2xl border border-gray-100 bg-white p-4 shadow-sm transition duration-300 hover:border-emerald-100 hover:shadow-md md:p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold text-gray-800">سفارش <span dir="ltr">#{{ $order->order_number }}</span></span>
                            @include('components.helper.badge', ['title' => $order->status->label(), 'class' => $order->status->badge()])
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-x-6 gap-y-1 text-sm text-gray-500">
                            <span><i class="fa fa-calendar ml-1" aria-hidden="true"></i>{{ jdate($order->created_at)->format('Y/m/d H:i') }}</span>
                            <span><i class="fa fa-box ml-1" aria-hidden="true"></i>{{ (int) $order->items_quantity }} عدد کالا</span>
                            <span>
                                @include('components.helper.badge', ['title' => $order->payment_status->label(), 'class' => $order->payment_status->badge()])
                            </span>
                            <x-shop.money :amount="$order->total" class="mr-auto font-black text-gray-800" />
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="mt-8">
            {{ $orders->links('dashboard.partials.pagination') }}
        </div>
    @endif

@endsection

@extends('layouts.app')

@section('title', 'نتیجه‌ی پرداخت')
@section('robots', 'noindex, nofollow')

@section('content')

    @php
        $outcome = $result->outcome;
        $isPaid = $outcome === \App\Enums\Shop\PaymentOutcome::Paid;
        $isPending = $outcome === \App\Enums\Shop\PaymentOutcome::Pending;
    @endphp

    <div class="px-3 md:p-0 md:mx-8 lg:mx-44 mb-16 mt-6">
        <section class="mx-auto max-w-xl rounded-3xl border border-stone-100 bg-white p-8 text-center shadow-sm" role="status">

            <span aria-hidden="true"
                class="mx-auto flex h-20 w-20 items-center justify-center rounded-full text-4xl
                    {{ $isPaid ? 'bg-emerald-50 text-emerald-600' : ($isPending ? 'bg-amber-50 text-amber-500' : 'bg-rose-50 text-rose-500') }}">
                <i class="fa {{ $isPaid ? 'fa-circle-check' : ($isPending ? 'fa-hourglass-half' : 'fa-circle-xmark') }}"></i>
            </span>

            <h1 class="mt-5 text-xl font-black text-stone-900">{{ $outcome->label() }}</h1>

            @if ($isPaid)
                <p class="mt-3 leading-8 text-stone-600">
                    سفارش شما ثبت شد و در صف آماده‌سازی قرار گرفت. وضعیت ارسال رو از «سفارش‌های من» دنبال کنید.
                </p>
            @elseif ($isPending)
                <p class="mt-3 leading-8 text-stone-600">
                    پرداخت شما هنوز تأیید نهایی نشده. اگه مبلغی از حسابتون کسر شده، نگران نباشید؛ تا چند دقیقه‌ی دیگه
                    وضعیت خودکار به‌روز میشه. می‌تونید این صفحه رو دوباره باز کنید.
                </p>
            @else
                <p class="mt-3 leading-8 text-stone-600">
                    پرداخت انجام نشد و مبلغی از حساب شما برداشت نشده است (اگه کسر شده باشه، تا ۷۲ ساعت به حسابتون
                    برمی‌گرده).
                    @if ($payable)
                        سفارش شما تا پایان مهلت رزرو نگه داشته شده؛ می‌تونید دوباره پرداخت کنید.
                    @endif
                </p>
            @endif

            <dl class="mx-auto mt-6 max-w-xs space-y-2 rounded-2xl bg-stone-50 p-4 text-sm">
                <div class="flex justify-between">
                    <dt class="text-stone-500">شماره سفارش</dt>
                    <dd class="font-bold" dir="ltr">{{ $order->order_number }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-stone-500">مبلغ</dt>
                    <dd><x-shop.money :amount="$order->total" class="font-bold" /></dd>
                </div>
                @if ($isPaid && filled($result->refId))
                    <div class="flex justify-between">
                        <dt class="text-stone-500">کد پیگیری پرداخت</dt>
                        <dd class="font-bold" dir="ltr">{{ $result->refId }}</dd>
                    </div>
                @endif
            </dl>

            <div class="mt-7 flex flex-col gap-3 sm:flex-row sm:justify-center">
                @if (! $isPaid && ! $isPending && $payable)
                    <form method="POST" action="{{ route('shop.payment.start', $order) }}"
                        onsubmit="this.querySelector('button').disabled = true">
                        @csrf
                        <button type="submit"
                            class="w-full cursor-pointer rounded-xl bg-emerald-600 px-8 py-3 font-bold text-white shadow-md shadow-emerald-600/20 transition hover:bg-emerald-700 disabled:opacity-60">
                            پرداخت مجدد
                        </button>
                    </form>
                @endif

                @if ($isPending)
                    <a href="{{ route('shop.payment.result', $order) }}"
                        class="rounded-xl bg-amber-500 px-8 py-3 font-bold text-white transition hover:bg-amber-600">بررسی دوباره</a>
                @endif

                <a href="{{ route('dashboard.orders.show', $order) }}"
                    class="rounded-xl bg-stone-100 px-8 py-3 font-medium text-stone-700 transition hover:bg-stone-200">مشاهده‌ی سفارش</a>
                <a href="{{ route('shop.index') }}"
                    class="rounded-xl px-8 py-3 text-stone-500 transition hover:text-emerald-700">بازگشت به فروشگاه</a>
            </div>
        </section>
    </div>

@endsection

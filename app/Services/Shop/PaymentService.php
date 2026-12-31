<?php

namespace App\Services\Shop;

use App\DTOs\Shop\PaymentCallbackResultData;
use App\DTOs\Shop\PaymentRequestData;
use App\DTOs\Shop\PaymentRequestResultData;
use App\DTOs\Shop\PaymentVerificationData;
use App\DTOs\Shop\PaymentVerificationResultData;
use App\Enums\Shop\OrderPaymentStatus;
use App\Enums\Shop\OrderStatus;
use App\Enums\Shop\PaymentGateway;
use App\Enums\Shop\PaymentOutcome;
use App\Enums\Shop\PaymentStatus;
use App\Exceptions\Shop\PaymentGatewayException;
use App\Exceptions\Shop\ShopException;
use App\Models\Shop\Order;
use App\Models\Shop\Payment;
use App\Services\Shop\Payment\PaymentGatewayFactory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * تمام عملیات پرداخت. کنترلرها فقط start() و complete() رو صدا می‌زنن.
 *
 * قوانین ایمنی:
 *  - پرداخت فقط بعد از Verify موفق درگاه «موفق» حساب میشه؛ خودِ Callback هیچ‌وقت کافی نیست.
 *  - هر پرداخت زیر قفل Cache (Cache::lock) تأیید میشه، پس دو Callback هم‌زمان یکی رو انجام میدن؛
 *    تماس HTTP با درگاه بیرون از تراکنش دیتابیسه.
 *  - Verify و تغییر سفارش/موجودی توی یک تراکنش، زیر قفل ردیف سفارش، ثبت میشن؛ Callback تکراری هیچ اثری نداره.
 *  - ستون order_paid_key (unique) در سطح دیتابیس تضمین می‌کنه برای هر سفارش فقط یک پرداخت موفق ثبت بشه.
 */
final class PaymentService
{
    public function __construct(
        private PaymentGatewayFactory $gateways,
        private InventoryService $inventory,
        private OrderStatusService $orderStatus,
    ) {}

    /** @return list<PaymentGateway> درگاه‌های فعال و آماده‌ی استفاده */
    public function availableGateways(): array
    {
        return $this->gateways->available();
    }

    public function defaultGateway(): ?PaymentGateway
    {
        return $this->availableGateways()[0] ?? null;
    }

    /**
     * شروع پرداخت یک سفارش؛ مشتری باید به redirectUrl نتیجه هدایت بشه.
     *
     * @param  string  $callbackUrl  آدرسی که درگاه مشتری رو بهش برمی‌گردونه (کنترلر با route() می‌سازه)
     *
     * @throws ShopException سفارش قابل پرداخت نیست، موجودی تموم شده، یا درگاه در دسترس نیست
     */
    public function start(Order $order, PaymentGateway $gateway, string $callbackUrl): PaymentRequestResultData
    {
        if (! in_array($gateway, $this->gateways->available(), true)) {
            throw ShopException::make('payment_unavailable');
        }

        $payment = $this->createPendingPayment($order, $gateway);
        $order = $payment->order;

        try {
            $result = $this->gateways->make($gateway)->requestPayment(new PaymentRequestData(
                orderNumber: (int) $order->order_number,
                amount: (int) $payment->amount,
                description: trans('shop.payment.description', ['number' => $order->order_number], 'fa'),
                callbackUrl: $callbackUrl,
                mobile: $order->recipient_mobile,
            ));
        } catch (PaymentGatewayException $e) {
            $this->markFailed($payment, $e->gatewayCode, $e->getMessage());
            Log::warning('shop.payment_request_failed', ['payment' => $payment->getKey(), 'code' => $e->gatewayCode]);

            throw ShopException::make('payment_unavailable');
        }

        $payment->forceFill(['authority' => $result->authority, 'gateway_code' => $result->gatewayCode])->save();

        return $result;
    }

    /**
     * بازگشت مشتری از درگاه (Authority و Status از Query Callback).
     * idempotent: Callback تکراری یا هم‌زمان هیچ اثر اضافه‌ای نداره.
     */
    public function complete(PaymentGateway $gateway, string $authority, ?string $callbackStatus): PaymentCallbackResultData
    {
        $payment = Payment::query()
            ->where('gateway', $gateway->value)
            ->where('authority', $authority)
            ->first();

        if ($payment === null) {
            return new PaymentCallbackResultData(PaymentOutcome::NotFound);
        }

        if ($payment->status === PaymentStatus::Paid) {
            return $this->resultFor(PaymentOutcome::Paid, $payment);
        }

        if ($callbackStatus !== 'OK') {
            $this->markFailed($payment, null, trans('shop.payment.canceled', [], 'fa'));

            return $this->resultFor(PaymentOutcome::Cancelled, $payment);
        }

        // حتی اگه قبلاً «ناموفق» ثبت شده باشه، Callback موفق باید دوباره از درگاه استعلام بشه
        return $this->verify($payment);
    }

    /**
     * نتیجه‌ی پرداخت یک سفارش، فقط از روی وضعیت ثبت‌شده توی دیتابیس (صفحه‌ی نتیجه با رفرش هم همون رو نشون میده).
     * null یعنی برای این سفارش هیچ تلاش پرداختی ثبت نشده.
     */
    public function resultForOrder(Order $order): ?PaymentCallbackResultData
    {
        if ($order->payment_status === OrderPaymentStatus::Paid) {
            $paid = $order->payments()->where('status', PaymentStatus::Paid->value)->first();

            return new PaymentCallbackResultData(PaymentOutcome::Paid, $order, $paid?->ref_id);
        }

        $latest = $order->payments()->first();

        if ($latest === null) {
            return null;
        }

        $outcome = match ($latest->status) {
            PaymentStatus::Pending => PaymentOutcome::Pending,
            PaymentStatus::Failed => PaymentOutcome::Failed,
            PaymentStatus::Paid => PaymentOutcome::Paid,
        };

        return new PaymentCallbackResultData($outcome, $order, $outcome === PaymentOutcome::Paid ? $latest->ref_id : null);
    }

    /**
     * استعلام و نهایی‌کردن یک پرداخت از درگاه. هم Callback صدا می‌زنه، هم دستور shop:reconcile-payments
     * (برای پرداختی که مشتری پولش رو داده ولی Callback به سایت نرسیده).
     */
    public function verify(Payment $payment): PaymentCallbackResultData
    {
        $lock = Cache::lock('shop:payment:verify:' . $payment->getKey(), 30);

        if (! $lock->get()) {
            // درخواست دیگه‌ای همین الان داره همین پرداخت رو بررسی می‌کنه
            return $this->resultFor(PaymentOutcome::Pending, $payment);
        }

        try {
            $payment->refresh();

            if ($payment->status === PaymentStatus::Paid) {
                return $this->resultFor(PaymentOutcome::Paid, $payment);
            }

            if ($payment->authority === null) {
                return $this->resultFor(PaymentOutcome::Failed, $payment);
            }

            try {
                $verification = $this->gateways->make($payment->gateway)->verifyPayment(
                    new PaymentVerificationData($payment->authority, (int) $payment->amount)
                );
            } catch (PaymentGatewayException $e) {
                // درگاه جواب نداد؛ وضعیت پرداخت دست‌نخورده می‌مونه و بعداً دوباره بررسی میشه
                Log::warning('shop.payment_verify_unreachable', ['payment' => $payment->getKey(), 'code' => $e->gatewayCode]);

                return $this->resultFor(PaymentOutcome::Pending, $payment);
            }

            if (! $verification->success) {
                $this->markFailed($payment, $verification->gatewayCode, $verification->message);

                return $this->resultFor(PaymentOutcome::Failed, $payment);
            }

            $this->finalizePaid($payment, $verification);

            return $this->resultFor(PaymentOutcome::Paid, $payment->refresh());
        } finally {
            $lock->release();
        }
    }

    // ───────────── داخلی ─────────────

    /** ردیف پرداخت «در انتظار» می‌سازه و رزرو سفارش رو تمدید می‌کنه (قبل از هر تماس با درگاه). */
    private function createPendingPayment(Order $order, PaymentGateway $gateway): Payment
    {
        return DB::transaction(function () use ($order, $gateway) {
            $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->isPayable()) {
                throw ShopException::make('order_not_payable');
            }

            try {
                $this->inventory->renewReservation($locked);
            } catch (ShopException $e) {
                throw $e->errorKey === 'insufficient_stock' ? ShopException::make('order_expired') : $e;
            }

            $payment = new Payment();
            $payment->forceFill([
                'order_id' => $locked->getKey(),
                'gateway' => $gateway,
                'amount' => $locked->total,
            ])->save();

            return $payment->setRelation('order', $locked->refresh());
        });
    }

    private function finalizePaid(Payment $payment, PaymentVerificationResultData $verification): void
    {
        DB::transaction(function () use ($payment, $verification) {
            // قفل ردیف سفارش: همه‌ی پرداخت‌های یک سفارش پشت سر هم پردازش میشن
            $order = Order::query()->whereKey($payment->order_id)->lockForUpdate()->firstOrFail();

            $alreadyPaid = Payment::query()
                ->where('order_id', $order->getKey())
                ->where('status', PaymentStatus::Paid->value)
                ->whereKeyNot($payment->getKey())
                ->exists();

            $payment->forceFill([
                'status' => PaymentStatus::Paid,
                'ref_id' => $verification->refId,
                'card_pan' => $verification->cardPan,
                'gateway_code' => $verification->gatewayCode,
                'error_message' => null,
                'paid_at' => now(),
                'order_paid_key' => $alreadyPaid ? null : $order->getKey(),
                'meta' => $alreadyPaid ? ['duplicate' => true] : $payment->meta,
            ])->save();

            if ($alreadyPaid) {
                $this->flagForReview($order, 'duplicate_payment', $payment);

                return;
            }

            if ($order->status !== OrderStatus::Pending) {
                // پرداخت بعد از بسته‌شدن سفارش (مثلاً لغو خودکار به‌خاطر عدم پرداخت): پول گرفته شده و باید بررسی بشه
                $order->forceFill(['payment_status' => OrderPaymentStatus::Paid, 'paid_at' => now()])->save();
                $this->flagForReview($order, 'payment_after_close', $payment);

                return;
            }

            $stockCommitted = $this->inventory->commit($order);
            $this->orderStatus->markPaid($order);

            if (! $stockCommitted) {
                $this->flagForReview($order->refresh(), 'payment_stock_shortage', $payment);
            }
        });
    }

    private function markFailed(Payment $payment, ?int $gatewayCode, ?string $message): void
    {
        DB::transaction(function () use ($payment, $gatewayCode, $message) {
            $payment->refresh();

            if ($payment->status === PaymentStatus::Paid) {
                return;
            }

            $payment->forceFill([
                'status' => PaymentStatus::Failed,
                'gateway_code' => $gatewayCode,
                'error_message' => Str::limit((string) $message, 250, ''),
            ])->save();

            // سفارشی که پرداخت موفقی داره هیچ‌وقت «ناموفق» علامت نمی‌خوره
            Order::query()
                ->whereKey($payment->order_id)
                ->where('payment_status', '!=', OrderPaymentStatus::Paid->value)
                ->update(['payment_status' => OrderPaymentStatus::Failed->value]);
        });
    }

    /** مواردی که پول گرفته شده ولی سفارش نیاز به بررسی دستی ادمین داره (ReviewReason): یادداشت توی تاریخچه + لاگ بحرانی */
    private function flagForReview(Order $order, string $reason, Payment $payment): void
    {
        // هشدار تازه، «بررسی انجام شد»ِ قبلی رو باطل می‌کنه تا دوباره توی صف بررسی ادمین بیاد
        $order->forceFill(['review_resolved_at' => null])->save();

        $order->recordStatus($order->status, $order->status, null, trans("shop.history.{$reason}", [], 'fa'));

        Log::critical("shop.{$reason}", ['order' => $order->getKey(), 'payment' => $payment->getKey()]);
    }

    private function resultFor(PaymentOutcome $outcome, Payment $payment): PaymentCallbackResultData
    {
        return new PaymentCallbackResultData(
            outcome: $outcome,
            order: Order::query()->find($payment->order_id),
            refId: $payment->ref_id,
        );
    }
}

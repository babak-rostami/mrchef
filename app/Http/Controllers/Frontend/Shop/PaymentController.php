<?php

namespace App\Http\Controllers\Frontend\Shop;

use App\Enums\Shop\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Frontend\Shop\Concerns\StartsPayment;
use App\Models\Shop\Order;
use App\Services\Shop\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * شروع پرداخت، بازگشت از درگاه و صفحه‌ی نتیجه.
 *
 * Callback هیچ‌وقت خودش نتیجه رو تعیین نمی‌کنه: PaymentService::complete با Verify سمت سرور تصمیم می‌گیره،
 * و صفحه‌ی نتیجه فقط وضعیت ثبت‌شده توی دیتابیس رو نشون میده (پس رفرش یا دست‌کاری آدرس چیزی عوض نمی‌کنه).
 */
class PaymentController extends Controller
{
    use StartsPayment;

    public function __construct(private PaymentService $payments) {}

    public function start(Order $order): RedirectResponse
    {
        Gate::authorize('view', $order);

        return $this->redirectToGateway($order, $this->payments);
    }

    public function callback(Request $request, PaymentGateway $gateway): RedirectResponse
    {
        $authority = $request->query('Authority');
        $status = $request->query('Status');

        if (! is_string($authority) || $authority === '' || mb_strlen($authority) > 100) {
            return redirect()->route('shop.index')->with('error', trans('shop.errors.payment_not_found', [], 'fa'));
        }

        $result = $this->payments->complete($gateway, $authority, is_string($status) ? $status : null);

        if ($result->order === null) {
            return redirect()->route('shop.index')->with('error', trans('shop.errors.payment_not_found', [], 'fa'));
        }

        return redirect()->route('shop.payment.result', $result->order);
    }

    public function result(Order $order): View|RedirectResponse
    {
        Gate::authorize('view', $order);

        $result = $this->payments->resultForOrder($order);

        if ($result === null) {
            return redirect()->route('dashboard.orders.show', $order);
        }

        return view('frontend.shop.payment-result', [
            'order' => $order,
            'result' => $result,
            'payable' => $order->isPayable() && $order->reserved_until?->isFuture(),
        ]);
    }
}

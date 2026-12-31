<?php

namespace App\Console\Commands\Shop;

use App\Enums\Shop\PaymentStatus;
use App\Models\Shop\Payment;
use App\Services\Shop\PaymentService;
use Illuminate\Console\Command;

class ReconcilePayments extends Command
{
    protected $signature = 'shop:reconcile-payments';

    protected $description = 'استعلام از درگاه برای پرداخت‌هایی که Callback‌شون به سایت نرسیده';

    public function handle(PaymentService $payments): int
    {
        $olderThan = now()->subMinutes((int) config('shop.payment.reconcile_after_minutes'));
        $newerThan = now()->subHours((int) config('shop.payment.reconcile_window_hours'));
        $checked = 0;

        Payment::query()
            ->where('status', PaymentStatus::Pending->value)
            ->whereNotNull('authority')
            ->whereBetween('created_at', [$newerThan, $olderThan])
            ->eachById(function (Payment $payment) use ($payments, &$checked) {
                $payments->verify($payment);
                $checked++;
            });

        $this->info("{$checked} پرداخت بررسی شد.");

        return self::SUCCESS;
    }
}

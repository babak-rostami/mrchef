<?php

namespace App\Services\Shop\Payment;

use App\Enums\Shop\PaymentGateway;
use App\Services\Shop\ShopSettings;
use Illuminate\Contracts\Container\Container;

/**
 * انتخاب پیاده‌سازی درگاه (Factory). درگاه جدید: یک case توی PaymentGateway + یک شاخه‌ی match اینجا.
 */
final class PaymentGatewayFactory
{
    public function __construct(
        private Container $container,
        private ShopSettings $settings,
    ) {}

    public function make(PaymentGateway $gateway): PaymentGatewayInterface
    {
        return match ($gateway) {
            PaymentGateway::Zarinpal => $this->container->make(ZarinpalGateway::class),
        };
    }

    /** ادمین فعالش کرده و تنظیمات محیطیش کامله؟ */
    public function isAvailable(PaymentGateway $gateway): bool
    {
        return $this->settings->bool($gateway->enabledSetting()) && $this->make($gateway)->isConfigured();
    }

    /** @return list<PaymentGateway> */
    public function available(): array
    {
        return array_values(array_filter(
            PaymentGateway::cases(),
            fn (PaymentGateway $gateway) => $this->isAvailable($gateway)
        ));
    }
}

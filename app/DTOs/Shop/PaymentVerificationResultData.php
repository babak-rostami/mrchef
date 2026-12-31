<?php

namespace App\DTOs\Shop;

/**
 * جواب قطعی درگاه به Verify. success=false یعنی درگاه صریحاً پرداخت رو تأیید نکرده؛
 * خطای ارتباطی اینجا نمیاد و با PaymentGatewayException اعلام میشه.
 */
final readonly class PaymentVerificationResultData
{
    public function __construct(
        public bool $success,
        public bool $alreadyVerified,
        public ?string $refId,
        public ?string $cardPan,
        public ?int $gatewayCode,
        public ?string $message = null,
    ) {}
}

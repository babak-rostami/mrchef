<?php

namespace App\Services\Messenger\Exceptions;

use RuntimeException;

/**
 * خطای API ربات (تلگرام/بله).
 *
 * عمداً exception قبلی (previous) زنجیر نمیشه: پیام خطای کلاینت HTTP شامل آدرس کامل
 * درخواست و در نتیجه «توکن ربات» است و نباید به لاگ یا جدول failed_jobs برسه.
 */
class BotApiException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly bool $retryable = false,
        private readonly ?int $errorCode = null,
        private readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message);
    }

    /** خطای موقتی (شبکه، ۵۰۰، ۴۲۹) که ارزش تلاش دوباره دارد */
    public function isRetryable(): bool
    {
        return $this->retryable;
    }

    public function errorCode(): ?int
    {
        return $this->errorCode;
    }

    /** ثانیه‌هایی که API برای ۴۲۹ خواسته صبر کنیم */
    public function retryAfter(): ?int
    {
        return $this->retryAfter;
    }
}

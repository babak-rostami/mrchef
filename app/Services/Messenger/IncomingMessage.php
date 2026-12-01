<?php

namespace App\Services\Messenger;

/**
 * پیام ورودیِ نرمال‌شده از Webhook (برای تلگرام و بله یکسانه).
 */
final class IncomingMessage
{
    public function __construct(
        public readonly string $chatId,
        public readonly string $chatType,
        public readonly string $text,
        public readonly ?string $username = null,
    ) {}

    /** فقط گفتگوی خصوصی با ربات برای اتصال حساب معتبره */
    public function isPrivate(): bool
    {
        return $this->chatType === 'private';
    }
}

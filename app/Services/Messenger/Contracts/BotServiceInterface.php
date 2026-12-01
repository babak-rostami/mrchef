<?php

namespace App\Services\Messenger\Contracts;

use App\Enums\MessengerProvider;
use App\Services\Messenger\Exceptions\BotApiException;
use App\Services\Messenger\IncomingMessage;
use Illuminate\Http\Request;

/**
 * قرارداد مشترک ربات‌های پیام‌رسان (تلگرام، بله، ...).
 * هر پیاده‌سازی جزئیات API و تفاوت‌های خودش (آدرس، لینک اتصال، تایید Webhook) رو مدیریت می‌کنه.
 */
interface BotServiceInterface
{
    public function provider(): MessengerProvider;

    /** توکن، نام کاربری ربات و secret وبهوک تنظیم شده؟ */
    public function isConfigured(): bool;

    // ───────────── ارسال پیام ─────────────

    /**
     * ارسال پیام متنی ساده.
     *
     * @throws BotApiException (isRetryable() مشخص می‌کنه تلاش دوباره معنی داره یا نه)
     */
    public function sendMessage(string $chatId, string $text): void;

    // ───────────── اتصال حساب ─────────────

    /** لینک ورود به ربات که با /start {token} باز میشه */
    public function deepLink(string $token): string;

    // ───────────── Webhook ─────────────

    /** آدرس کامل Webhook (شامل secret) */
    public function webhookUrl(): string;

    /** @throws BotApiException */
    public function setWebhook(): void;

    /** @throws BotApiException */
    public function deleteWebhook(): void;

    /**
     * @return array<string, mixed>
     *
     * @throws BotApiException
     */
    public function webhookInfo(): array;

    /** درخواست Webhook واقعاً از طرف پیام‌رسان اومده؟ (secret آدرس + هدر در صورت پشتیبانی) */
    public function verifyWebhookRequest(Request $request, string $secret): bool;

    /**
     * Update خام Webhook رو به پیام نرمال‌شده تبدیل می‌کنه؛ برای هر چیزی که پیام متنی نیست null.
     *
     * @param  array<string, mixed>  $update
     */
    public function parseUpdate(array $update): ?IncomingMessage;
}

<?php

namespace App\Services\Messenger;

use App\Enums\MessengerProvider;
use App\Services\Messenger\Contracts\BotServiceInterface;
use App\Services\Messenger\Exceptions\BotApiException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * تنها نقطه‌ی دسترسی به سرویس هر پیام‌رسان + ارسال پیام با مدیریت خطای یکسان.
 */
class MessengerManager
{
    public function __construct(
        private TelegramBotService $telegram,
        private BaleBotService $bale,
    ) {}

    public function service(MessengerProvider $provider): BotServiceInterface
    {
        return match ($provider) {
            MessengerProvider::Telegram => $this->telegram,
            MessengerProvider::Bale => $this->bale,
        };
    }

    /** @return array<string, BotServiceInterface> کلید = مقدار enum */
    public function all(): array
    {
        $services = [];

        foreach (MessengerProvider::cases() as $provider) {
            $services[$provider->value] = $this->service($provider);
        }

        return $services;
    }

    /**
     * ارسال پیام (هم برای اعلان‌ها، هم پاسخ‌های ربات).
     *
     * - خطای موقتی (شبکه/۵۰۰/۴۲۹): exception پرتاب میشه تا Queue دوباره تلاش کنه
     * - خطای دائمی (مثلاً کاربر ربات رو بلاک کرده): فقط یه هشدار بدون اطلاعات حساس لاگ میشه
     *   و کار تموم میشه؛ تلاش دوباره فایده‌ای نداره.
     *
     * @throws BotApiException
     */
    public function deliver(MessengerProvider $provider, string $chatId, string $text): void
    {
        $service = $this->service($provider);

        if (! $service->isConfigured()) {
            Log::warning('messenger.not_configured', ['provider' => $provider->value]);

            return;
        }

        try {
            $service->sendMessage($chatId, Str::limit($text, 3800, '…'));
        } catch (BotApiException $e) {
            if ($e->isRetryable()) {
                throw $e;
            }

            // عمداً نه chat_id، نه متن پیام و نه توکن لاگ نمیشه
            Log::warning('messenger.delivery_rejected', [
                'provider' => $provider->value,
                'error_code' => $e->errorCode(),
                'reason' => $e->getMessage(),
            ]);
        }
    }
}

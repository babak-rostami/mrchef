<?php

namespace App\Services\Messenger;

use App\Enums\MessengerProvider;
use Illuminate\Http\Request;

class TelegramBotService extends AbstractBotService
{
    public function provider(): MessengerProvider
    {
        return MessengerProvider::Telegram;
    }

    protected function defaultApiUrl(): string
    {
        return 'https://api.telegram.org';
    }

    public function deepLink(string $token): string
    {
        return 'https://t.me/' . ltrim((string) $this->setting('username'), '@') . '?start=' . $token;
    }

    /**
     * تلگرام secret_token رو ثبت می‌کنه و توی هدر هر درخواست Webhook می‌فرسته.
     * allowed_updates: فقط پیام‌های معمولی لازمه، بقیه‌ی Updateها اصلاً فرستاده نمیشن.
     */
    protected function webhookParameters(): array
    {
        return array_merge(parent::webhookParameters(), [
            'secret_token' => $this->secret(),
            'allowed_updates' => ['message'],
            'max_connections' => 20,
        ]);
    }

    /** هم secret آدرس، هم هدر X-Telegram-Bot-Api-Secret-Token باید درست باشن */
    public function verifyWebhookRequest(Request $request, string $secret): bool
    {
        return parent::verifyWebhookRequest($request, $secret)
            && hash_equals($this->secret(), (string) $request->header('X-Telegram-Bot-Api-Secret-Token', ''));
    }
}

<?php

namespace App\Services\Messenger;

use App\Enums\MessengerProvider;

/**
 * API بله (tapi.bale.ai) با Telegram Bot API سازگاره. مستندات منتشرشده‌ای برای secret_token
 * توی setWebhook بله پیدا نشد، پس تایید Webhook فقط با secret داخل آدرس انجام میشه.
 */
class BaleBotService extends AbstractBotService
{
    public function provider(): MessengerProvider
    {
        return MessengerProvider::Bale;
    }

    protected function defaultApiUrl(): string
    {
        return 'https://tapi.bale.ai';
    }

    public function deepLink(string $token): string
    {
        return 'https://ble.ir/' . ltrim((string) $this->setting('username'), '@') . '?start=' . $token;
    }
}

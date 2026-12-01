<?php

namespace App\Services\Messenger;

use App\Enums\MessengerProvider;
use App\Services\Messenger\Contracts\BotServiceInterface;
use App\Services\Messenger\Exceptions\BotApiException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * بخش مشترکِ ربات‌های سازگار با Telegram Bot API (تلگرام و بله):
 * فراخوانی HTTP، مدیریت خطا، پاک‌کردن توکن از پیام خطا و تبدیل Update به پیام نرمال.
 * هر سرویس نهایی فقط تفاوت‌های خودش (آدرس API، لینک اتصال، پارامترهای Webhook) رو تعریف می‌کنه.
 */
abstract class AbstractBotService implements BotServiceInterface
{
    abstract public function provider(): MessengerProvider;

    abstract public function deepLink(string $token): string;

    abstract protected function defaultApiUrl(): string;

    public function isConfigured(): bool
    {
        return filled($this->setting('token'))
            && filled($this->setting('username'))
            && filled($this->setting('webhook_secret'));
    }

    public function sendMessage(string $chatId, string $text): void
    {
        $this->call('sendMessage', [
            'chat_id' => $chatId,
            'text' => $text,
        ]);
    }

    public function webhookUrl(): string
    {
        return route('webhooks.messenger', [
            'provider' => $this->provider()->value,
            'secret' => $this->secret(),
        ]);
    }

    public function setWebhook(): void
    {
        $this->call('setWebhook', $this->webhookParameters());
    }

    public function deleteWebhook(): void
    {
        $this->call('deleteWebhook');
    }

    public function webhookInfo(): array
    {
        $result = $this->call('getWebhookInfo')['result'] ?? [];

        return is_array($result) ? $result : [];
    }

    public function verifyWebhookRequest(Request $request, string $secret): bool
    {
        return $this->secret() !== '' && hash_equals($this->secret(), $secret);
    }

    public function parseUpdate(array $update): ?IncomingMessage
    {
        $message = $update['message'] ?? null;

        if (! is_array($message) || ! is_array($message['chat'] ?? null)) {
            return null;
        }

        $chatId = $message['chat']['id'] ?? null;

        // شناسه‌ی گفتگو همیشه عددیه؛ هر چیز دیگه‌ای مشکوکه و نادیده گرفته میشه
        if ((! is_int($chatId) && ! is_string($chatId)) || ! preg_match('/^-?\d{1,20}$/', (string) $chatId)) {
            return null;
        }

        $text = $message['text'] ?? null;

        if (! is_string($text) || trim($text) === '') {
            return null;
        }

        $username = $message['from']['username'] ?? null;

        return new IncomingMessage(
            chatId: (string) $chatId,
            chatType: (string) ($message['chat']['type'] ?? 'private'),
            text: trim($text),
            username: is_string($username) && $username !== '' ? mb_substr($username, 0, 64) : null,
        );
    }

    /** پارامترهای setWebhook؛ هر پیام‌رسان می‌تونه اضافه کنه */
    protected function webhookParameters(): array
    {
        return ['url' => $this->webhookUrl()];
    }

    protected function setting(string $key, mixed $default = null): mixed
    {
        return config("messenger.bots.{$this->provider()->value}.{$key}", $default);
    }

    protected function secret(): string
    {
        return (string) $this->setting('webhook_secret', '');
    }

    /**
     * فراخوانی یک متد API. در صورت خطا همیشه BotApiException (با پیام بدون توکن) پرتاب میشه.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function call(string $method, array $params = []): array
    {
        $token = (string) $this->setting('token', '');
        $base = rtrim((string) $this->setting('api_url', $this->defaultApiUrl()), '/');
        $url = "{$base}/bot{$token}/{$method}";

        try {
            $response = $this->http()->post($url, $params);
        } catch (Throwable $e) {
            // خطای اتصال/timeout: موقتیه، ارزش تلاش دوباره داره. پیام خام شامل آدرس (= توکن) است.
            throw new BotApiException($this->scrub($e->getMessage()), retryable: true);
        }

        $json = $response->json();
        $json = is_array($json) ? $json : [];

        if ($response->successful() && ($json['ok'] ?? false) === true) {
            return $json;
        }

        $code = (int) ($json['error_code'] ?? $response->status());
        $description = $this->scrub((string) ($json['description'] ?? 'unknown error'));
        $retryAfter = isset($json['parameters']['retry_after']) ? (int) $json['parameters']['retry_after'] : null;

        throw new BotApiException(
            "{$this->provider()->value} API error {$code}: {$description}",
            retryable: $code === 429 || $code >= 500,
            errorCode: $code,
            retryAfter: $retryAfter,
        );
    }

    protected function http(): PendingRequest
    {
        $request = Http::acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout((int) $this->setting('timeout', 10));

        if ($proxy = $this->setting('proxy')) {
            $request = $request->withOptions(['proxy' => $proxy]);
        }

        return $request;
    }

    /** توکن و secret رو از هر متنی که ممکنه لاگ بشه حذف می‌کنه */
    protected function scrub(string $text): string
    {
        foreach ([(string) $this->setting('token', ''), $this->secret()] as $sensitive) {
            if ($sensitive !== '') {
                $text = str_replace($sensitive, '[hidden]', $text);
            }
        }

        return $text;
    }
}

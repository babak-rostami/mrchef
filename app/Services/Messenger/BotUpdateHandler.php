<?php

namespace App\Services\Messenger;

use App\Enums\LinkStatus;
use App\Enums\MessengerProvider;
use App\Jobs\SendBotMessage;
use App\Models\MessengerAccount;
use App\Services\Messenger\Contracts\BotServiceInterface;
use App\Support\Messenger\MessengerTemplates;
use Illuminate\Support\Facades\RateLimiter;

/**
 * پردازش Update های Webhook (فقط گفتگوی خصوصی با ربات):
 *  - «/start {token}» → اتصال حساب
 *  - هر چیز دیگه (/start بدون توکن یا هر متن دیگه) → پیام راهنما، یا «حساب شما متصل است» اگه قبلاً متصل شده
 */
class BotUpdateHandler
{
    /** حداکثر پیامِ پاسخ‌داده‌شده در دقیقه برای هر گفتگو (ربات نباید قابل سوءاستفاده برای اسپم باشه) */
    private const MAX_MESSAGES_PER_MINUTE = 10;

    public function __construct(private MessengerLinkService $links) {}

    /**
     * @param  array<string, mixed>  $update
     */
    public function handle(BotServiceInterface $service, array $update): void
    {
        $message = $service->parseUpdate($update);

        if (! $message || ! $message->isPrivate()) {
            return;
        }

        $provider = $service->provider();

        if ($this->tooManyMessages($provider, $message->chatId)) {
            return;
        }

        $token = $this->startToken($message->text);

        // بدون توکن: خطا یا سکوت نه، یه راهنمای مفهوم
        if ($token === null) {
            $this->greet($provider, $message->chatId);

            return;
        }

        // فرمت توکن‌های ما: ۴۸ کاراکتر hex. هر چیز دیگه‌ای حتی به دیتابیس نمی‌رسه.
        if (! preg_match('/^[A-Za-z0-9_-]{16,128}$/', $token)) {
            $this->reply($provider, $message->chatId, 'bot.invalid_token');

            return;
        }

        $result = $this->links->confirm($provider, $token, $message);

        match ($result->status) {
            LinkStatus::Linked => $this->afterLinked($provider, $message, $result),
            LinkStatus::AlreadyLinked => $this->reply($provider, $message->chatId, 'bot.already_connected'),
            LinkStatus::InvalidToken => $this->reply($provider, $message->chatId, 'bot.invalid_token'),
            LinkStatus::ChatTaken => $this->reply($provider, $message->chatId, 'bot.chat_taken'),
        };
    }

    private function afterLinked(MessengerProvider $provider, IncomingMessage $message, LinkResult $result): void
    {
        $this->reply($provider, $message->chatId, 'bot.linked');

        // «تغییر حساب»: به حساب قبلی هم خبر میدیم که دیگه اعلانی نمی‌گیره
        if ($result->previousChatId !== null) {
            $this->reply($provider, $result->previousChatId, 'bot.unlinked');
        }
    }

    /** پاسخ به پیام بدون توکن: متصل‌ها «حساب شما متصل است» می‌بینن، بقیه راهنمای عضویت و اتصال */
    private function greet(MessengerProvider $provider, string $chatId): void
    {
        $isConnected = MessengerAccount::query()
            ->where('provider', $provider->value)
            ->where('chat_id', $chatId)
            ->exists();

        $this->reply($provider, $chatId, $isConnected ? 'bot.already_connected' : 'bot.welcome');
    }

    /**
     * توکنِ پیام «/start {token}» یا null اگه پیام این شکلی نیست (یا توکن نداره).
     * فرمت‌های معتبر: «/start TOKEN» و «/start@BotName TOKEN»
     */
    private function startToken(string $text): ?string
    {
        if (! preg_match('/^\/start(?:@[A-Za-z0-9_]+)?\s+(\S+)\s*$/u', $text, $matches)) {
            return null;
        }

        return $matches[1];
    }

    private function tooManyMessages(MessengerProvider $provider, string $chatId): bool
    {
        $key = "messenger-bot:{$provider->value}:{$chatId}";

        if (RateLimiter::tooManyAttempts($key, self::MAX_MESSAGES_PER_MINUTE)) {
            return true;
        }

        RateLimiter::hit($key, 60);

        return false;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function reply(MessengerProvider $provider, string $chatId, string $template, array $data = []): void
    {
        SendBotMessage::dispatch($provider, $chatId, MessengerTemplates::render($template, $data));
    }
}

<?php

namespace App\Jobs;

use App\Enums\MessengerProvider;
use App\Services\Messenger\MessengerManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * ارسال پاسخ ربات (مثلاً «اتصال انجام شد») بیرون از درخواست Webhook تا Webhook سریع جواب بده.
 * روی صف اختصاصی ربات‌ها اجرا میشه (config('messenger.queue')).
 */
class SendBotMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly MessengerProvider $provider,
        public readonly string $chatId,
        public readonly string $text,
    ) {
        $this->onQueue(config('messenger.queue', 'bot'));
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [15, 90, 300];
    }

    public function handle(MessengerManager $manager): void
    {
        $manager->deliver($this->provider, $this->chatId, $this->text);
    }
}

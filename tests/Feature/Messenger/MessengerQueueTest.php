<?php

use App\Enums\MessengerProvider;
use App\Jobs\SendBotMessage;
use App\Models\User;
use App\Notifications\MessengerNotification;
use App\Services\Messenger\MessengerLinkService;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Messenger;

/*
| همه‌ی Jobهای ربات‌ها (پاسخ‌های ربات و اعلان‌های سایت، هم تلگرام هم بله) فقط روی صف
| اختصاصی «bot» میان؛ Worker اون صف توی docker-compose.yml (سرویس queue-bot) تعریف شده.
*/

beforeEach(function () {
    Messenger::configure();
});

test('bot replies are queued on the dedicated bot queue', function (string $provider) {
    Queue::fake();
    $user = User::factory()->create();
    $link = app(MessengerLinkService::class)->activeLink($user, MessengerProvider::from($provider));

    Messenger::webhook($this, $provider, Messenger::update('555', "/start {$link['token']}"))->assertOk();

    Queue::assertPushedOn('bot', SendBotMessage::class);
    Queue::assertNotPushed(SendBotMessage::class, fn ($job, $queue) => $queue !== 'bot');
})->with(['telegram', 'bale']);

test('every notification job, one per connected messenger, runs on the bot queue', function () {
    Queue::fake();
    $user = User::factory()->create();
    Messenger::link($user, 'telegram');
    Messenger::link($user, 'bale');

    $user->notify(new MessengerNotification('profile.approved', ['url' => 'https://example.test/dashboard']));

    Queue::assertPushed(SendQueuedNotifications::class, 2);
    Queue::assertPushedOn('bot', SendQueuedNotifications::class);
    Queue::assertNotPushed(SendQueuedNotifications::class, fn ($job, $queue) => $queue !== 'bot');
});

test('the queue name comes from the configuration', function () {
    config(['messenger.queue' => 'custom-bot-queue']);
    Queue::fake();
    $user = User::factory()->create();
    Messenger::link($user, 'telegram');

    dispatch(new SendBotMessage(MessengerProvider::Telegram, '555', 'x'));
    $user->notify(new MessengerNotification('profile.approved', ['url' => 'https://example.test']));

    Queue::assertPushedOn('custom-bot-queue', SendBotMessage::class);
    Queue::assertPushedOn('custom-bot-queue', SendQueuedNotifications::class);
});

test('docker compose runs a worker for exactly this queue', function () {
    $compose = file_get_contents(base_path('docker-compose.yml'));

    expect($compose)
        ->toContain('queue-bot:')
        ->toContain('queue:work --queue=' . config('messenger.queue'));
});

<?php

use App\Enums\MessengerProvider;
use App\Jobs\SendBotMessage;
use App\Models\Comment;
use App\Models\Recipe;
use App\Models\User;
use App\Notifications\Channels\MessengerChannel;
use App\Notifications\MessengerNotification;
use App\Services\Messenger\BaleBotService;
use App\Services\Messenger\Exceptions\BotApiException;
use App\Services\Messenger\MessengerManager;
use App\Services\Messenger\TelegramBotService;
use App\Support\Messenger\MessengerTemplates;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\Support\Messenger;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->withoutVite();
    Messenger::configure();
});

// ------------------------------------------------------------------
// سرویس‌ها: آدرس‌ها، پارامترها، Webhook
// ------------------------------------------------------------------

test('telegram messages go to the bot api with the token only in the url', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);

    app(TelegramBotService::class)->sendMessage('555', 'hello');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.telegram.org/bot111:TELEGRAM-TOKEN/sendMessage'
        && $request['chat_id'] === '555'
        && $request['text'] === 'hello'
        && ! isset($request['token']));
});

test('bale messages go to its own api host', function () {
    Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => true, 'result' => []])]);

    app(BaleBotService::class)->sendMessage('777', 'سلام');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://tapi.bale.ai/bot222:BALE-TOKEN/sendMessage'
        && $request['chat_id'] === '777'
        && $request['text'] === 'سلام');
});

test('the api url and an optional proxy come from the configuration', function () {
    config(['messenger.bots.telegram.api_url' => 'https://tg-mirror.example.test/']);
    Http::fake(['tg-mirror.example.test/*' => Http::response(['ok' => true, 'result' => []])]);

    app(TelegramBotService::class)->sendMessage('555', 'hi');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://tg-mirror.example.test/bot111:TELEGRAM-TOKEN/sendMessage');
});

test('deep links point to the right bot', function () {
    expect(app(TelegramBotService::class)->deepLink('abc'))->toBe('https://t.me/mrchef_test_bot?start=abc')
        ->and(app(BaleBotService::class)->deepLink('abc'))->toBe('https://ble.ir/mrchef_bale_bot?start=abc');

    config(['messenger.bots.telegram.username' => '@with_at_sign']);

    expect(app(TelegramBotService::class)->deepLink('abc'))->toBe('https://t.me/with_at_sign?start=abc');
});

test('the webhook url contains the provider and the secret', function () {
    expect(app(TelegramBotService::class)->webhookUrl())->toEndWith('/webhooks/telegram/' . Messenger::TELEGRAM_SECRET)
        ->and(app(BaleBotService::class)->webhookUrl())->toEndWith('/webhooks/bale/' . Messenger::BALE_SECRET);
});

test('telegram registers its webhook with a secret token and only message updates', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => true])]);

    app(TelegramBotService::class)->setWebhook();

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/setWebhook')
        && $request['url'] === app(TelegramBotService::class)->webhookUrl()
        && $request['secret_token'] === Messenger::TELEGRAM_SECRET
        && $request['allowed_updates'] === ['message']);
});

test('bale registers its webhook with the url only', function () {
    Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => true, 'result' => true])]);

    app(BaleBotService::class)->setWebhook();

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/setWebhook')
        && $request['url'] === app(BaleBotService::class)->webhookUrl()
        && ! isset($request['secret_token']));
});

test('only plain text messages with a numeric chat id are parsed', function (array $update, ?string $expectedChatId) {
    expect(app(TelegramBotService::class)->parseUpdate($update)?->chatId)->toBe($expectedChatId);
})->with([
    'plain message' => [['message' => ['chat' => ['id' => 55, 'type' => 'private'], 'text' => '/start']], '55'],
    'chat id as string' => [['message' => ['chat' => ['id' => '55', 'type' => 'private'], 'text' => 'hi']], '55'],
    'edited message' => [['edited_message' => ['chat' => ['id' => 55], 'text' => 'hi']], null],
    'callback query' => [['callback_query' => ['id' => 'x']], null],
    'photo without text' => [['message' => ['chat' => ['id' => 55, 'type' => 'private'], 'photo' => []]], null],
    'non numeric chat id' => [['message' => ['chat' => ['id' => 'abc', 'type' => 'private'], 'text' => 'hi']], null],
    'array chat id' => [['message' => ['chat' => ['id' => [1], 'type' => 'private'], 'text' => 'hi']], null],
    'empty update' => [[], null],
]);

// ------------------------------------------------------------------
// خطاها
// ------------------------------------------------------------------

test('api errors are classified as retryable or permanent', function (int $status, array $body, bool $retryable) {
    Http::fake(['api.telegram.org/*' => Http::response($body, $status)]);

    try {
        app(TelegramBotService::class)->sendMessage('555', 'x');
        $this->fail('expected a BotApiException');
    } catch (BotApiException $e) {
        expect($e->isRetryable())->toBe($retryable);
    }
})->with([
    'server error' => [500, ['ok' => false, 'error_code' => 500, 'description' => 'Internal Server Error'], true],
    'bad gateway without body' => [502, [], true],
    'flood control' => [429, ['ok' => false, 'error_code' => 429, 'description' => 'Too Many Requests', 'parameters' => ['retry_after' => 7]], true],
    'bot blocked by the user' => [403, ['ok' => false, 'error_code' => 403, 'description' => 'Forbidden: bot was blocked by the user'], false],
    'chat not found' => [400, ['ok' => false, 'error_code' => 400, 'description' => 'Bad Request: chat not found'], false],
    'invalid token' => [401, ['ok' => false, 'error_code' => 401, 'description' => 'Unauthorized'], false],
    'ok false with http 200' => [200, ['ok' => false, 'error_code' => 400, 'description' => 'Bad Request'], false],
]);

test('the retry-after of a flood control error is exposed', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'error_code' => 429, 'parameters' => ['retry_after' => 7]], 429)]);

    try {
        app(TelegramBotService::class)->sendMessage('555', 'x');
        $this->fail('expected a BotApiException');
    } catch (BotApiException $e) {
        expect($e->retryAfter())->toBe(7)->and($e->errorCode())->toBe(429);
    }
});

test('a connection failure is retryable and the bot token never leaks into the error', function () {
    Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out for https://api.telegram.org/bot111:TELEGRAM-TOKEN/sendMessage'));

    try {
        app(TelegramBotService::class)->sendMessage('555', 'x');
        $this->fail('expected a BotApiException');
    } catch (BotApiException $e) {
        expect($e->isRetryable())->toBeTrue()
            ->and($e->getMessage())->not->toContain('111:TELEGRAM-TOKEN')
            // exception اصلی (که توکن داره) زنجیر نمیشه تا به لاگ/failed_jobs نرسه
            ->and($e->getPrevious())->toBeNull();
    }
});

test('the manager lets retryable failures bubble up so the queue retries', function () {
    Http::fake(['api.telegram.org/*' => Http::response([], 500)]);

    expect(fn () => app(MessengerManager::class)->deliver(MessengerProvider::Telegram, '555', 'x'))
        ->toThrow(BotApiException::class);
});

test('a permanent rejection is logged without sensitive data and not retried', function () {
    Log::spy();
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'error_code' => 403, 'description' => 'Forbidden: bot was blocked by the user'], 403)]);

    app(MessengerManager::class)->deliver(MessengerProvider::Telegram, '555', 'پیام خصوصی کاربر');

    Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context) {
        $logged = json_encode($context, JSON_UNESCAPED_UNICODE);

        return $message === 'messenger.delivery_rejected'
            && ! str_contains($logged, '555')
            && ! str_contains($logged, 'پیام خصوصی کاربر')
            && ! str_contains($logged, '111:TELEGRAM-TOKEN');
    });
});

test('a bot without settings is skipped quietly', function () {
    Http::fake();
    config(['messenger.bots.bale.token' => null]);

    app(MessengerManager::class)->deliver(MessengerProvider::Bale, '777', 'x');

    Http::assertNothingSent();
});

test('very long messages are cut to the platform limit', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);

    app(MessengerManager::class)->deliver(MessengerProvider::Telegram, '555', str_repeat('ا', 10000));

    Http::assertSent(fn (Request $request) => mb_strlen($request['text']) <= 3801);
});

test('the bot reply job delivers through the same manager', function () {
    Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => true, 'result' => []])]);

    (new SendBotMessage(MessengerProvider::Bale, '777', 'سلام'))->handle(app(MessengerManager::class));

    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'tapi.bale.ai') && $request['chat_id'] === '777');
});

// ------------------------------------------------------------------
// کانال اعلان
// ------------------------------------------------------------------

test('the notification only uses the channels the user has connected', function () {
    $user = User::factory()->create();
    $notification = new MessengerNotification('contact.admin_new', ['name' => 'a', 'excerpt' => 'b', 'url' => 'c']);

    expect($notification->via($user))->toBe([]);

    Messenger::link($user, 'bale');
    expect($notification->via($user))->toBe(['bale']);

    Messenger::link($user, 'telegram');
    expect(collect($notification->via($user))->sort()->values()->all())->toBe(['bale', 'telegram']);
});

test('a notification with an unknown template fails right away, not later in the worker', function () {
    expect(fn () => new MessengerNotification('does.not_exist'))->toThrow(InvalidArgumentException::class);
});

test('the channel sends to the account the user has right now and does nothing without one', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);
    $user = User::factory()->create();
    $channel = new MessengerChannel(MessengerProvider::Telegram, app(MessengerManager::class));
    $notification = new MessengerNotification('profile.approved', ['url' => 'https://example.test/dashboard']);

    $channel->send($user, $notification);
    Http::assertNothingSent();

    Messenger::link($user, 'telegram', '4242');
    $channel->send($user, $notification);

    Http::assertSent(fn (Request $request) => $request['chat_id'] === '4242' && str_contains($request['text'], 'https://example.test/dashboard'));
});

test('a reply reaches every connected messenger through the real queue pipeline', function () {
    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => true, 'result' => []]),
        'tapi.bale.ai/*' => Http::response(['ok' => true, 'result' => []]),
    ]);

    $recipe = Recipe::factory()->published()->create(['title' => 'Chocolate cake recipe']);
    $author = User::factory()->create();
    Messenger::link($author, 'telegram', '4242');
    Messenger::link($author, 'bale', '9191');
    $comment = Comment::factory()->onRecipe($recipe)->create(['user_id' => $author->id]);

    actingAs(User::factory()->create(['name' => 'علی رضایی']))
        ->postJson(route('comment.store'), ['comment_id' => $comment->id, 'body' => 'پاسخ من'])
        ->assertOk();

    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'api.telegram.org/bot111:TELEGRAM-TOKEN/sendMessage')
        && $request['chat_id'] === '4242'
        && str_contains($request['text'], 'علی رضایی')
        && str_contains($request['text'], route('recipes.show', $recipe->slug)));

    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'tapi.bale.ai/bot222:BALE-TOKEN/sendMessage')
        && $request['chat_id'] === '9191');
});

// ------------------------------------------------------------------
// قالب پیام‌ها
// ------------------------------------------------------------------

test('templates replace placeholders and never re-scan user supplied values', function () {
    $text = MessengerTemplates::render('comment.reply_received', [
        'name' => '{url}',
        'title' => 'کیک',
        'url' => 'https://example.test/recipe/cake',
    ]);

    // «{url}» داخل اسم کاربر همون‌طور می‌مونه؛ فقط جای‌نگهدار واقعیِ قالب جایگزین میشه
    expect($text)->toContain('از طرف {url} برای شما')
        ->and(substr_count($text, 'https://example.test/recipe/cake'))->toBe(1);
});

test('the reply message follows the agreed wording', function () {
    $text = MessengerTemplates::render('comment.reply_received', ['name' => 'علی', 'title' => 'کیک', 'url' => 'https://example.test/x']);

    expect($text)->toStartWith("سلام 👋\n")
        ->and($text)->toContain('مشاهده پاسخ:')
        ->and($text)->toEndWith('https://example.test/x');
});

test('every template in the language file renders as plain text', function () {
    $templates = trans('messenger', [], MessengerTemplates::LOCALE);

    foreach ($templates as $group => $messages) {
        foreach ($messages as $name => $template) {
            // قالب‌ها فقط جای‌نگهدارهای ساده دارن و هیچ تگ HTML یا Markdown ای ندارن
            expect($template)->toBeString()->not->toContain('<')->not->toContain('**');
            expect(MessengerTemplates::render("{$group}.{$name}"))->toBeString();
        }
    }
});

// ------------------------------------------------------------------
// دستور artisan
// ------------------------------------------------------------------

test('the artisan command registers the webhook of the requested bot only', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => true])]);

    $this->artisan('messenger:webhook', ['action' => 'set', 'provider' => 'telegram'])->assertSuccessful();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/setWebhook'));
});

test('the artisan command can delete and inspect webhooks', function () {
    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['url' => 'https://x.test/webhooks/telegram/' . Messenger::TELEGRAM_SECRET, 'pending_update_count' => 0]]),
    ]);

    $this->artisan('messenger:webhook', ['action' => 'info', 'provider' => 'telegram'])->assertSuccessful();
    $this->artisan('messenger:webhook', ['action' => 'delete', 'provider' => 'telegram'])->assertSuccessful();

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/getWebhookInfo'));
    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/deleteWebhook'));
});

test('the artisan command refuses a bot without settings and bad arguments', function () {
    Http::fake();
    config(['messenger.bots.bale.token' => null]);

    $this->artisan('messenger:webhook', ['action' => 'set', 'provider' => 'bale'])->assertFailed();
    $this->artisan('messenger:webhook', ['action' => 'explode'])->assertExitCode(2);
    $this->artisan('messenger:webhook', ['action' => 'set', 'provider' => 'signal'])->assertExitCode(2);

    Http::assertNothingSent();
});

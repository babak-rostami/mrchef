<?php

use App\Enums\LinkStatus;
use App\Enums\MessengerProvider;
use App\Jobs\SendBotMessage;
use App\Models\MessengerAccount;
use App\Models\MessengerLinkToken;
use App\Models\User;
use App\Services\Messenger\IncomingMessage;
use App\Services\Messenger\MessengerLinkService;
use App\Support\Messenger\MessengerTemplates;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Messenger;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\postJson;

beforeEach(function () {
    Messenger::configure();
    Queue::fake();
});

/** @return array{token: string, url: string, expires_at: \Illuminate\Support\Carbon} */
function webhookActiveLink(User $user, MessengerProvider $provider = MessengerProvider::Telegram): array
{
    return app(MessengerLinkService::class)->activeLink($user, $provider);
}

function assertBotReplied(string $chatId, string $template): void
{
    $expected = MessengerTemplates::render($template);

    Queue::assertPushed(SendBotMessage::class, fn (SendBotMessage $job) => $job->chatId === $chatId && $job->text === $expected);
}

// ------------------------------------------------------------------
// متن پیام‌های ربات (دقیقاً همونی که تعیین شده)
// ------------------------------------------------------------------

test('the bot messages are exactly the agreed wording', function () {
    expect(MessengerTemplates::render('bot.linked'))->toBe(
        "سلام! 👋\nاتصال شما به اعلان‌های سایت آشپزی با بهنام با موفقیت انجام شد. ❤️\nاز این به بعد اعلان‌های مربوط به فعالیت شما در سایت از طریق همین بات برات ارسال می‌شه."
    );

    expect(MessengerTemplates::render('bot.welcome'))->toBe(
        "سلام! 👋\nبرای دریافت اعلان‌های سایت آشپزی با بهنام، ابتدا باید در سایت عضو شوید و حساب کاربری خود را فعال کنید.\nسپس از طریق داشبورد سایت حساب خود را به اعلان‌های سایت متصل کنید:\nhttps://behnamchef.com"
    );
});

// ------------------------------------------------------------------
// امنیت خودِ Webhook
// ------------------------------------------------------------------

test('a wrong secret in the url is a 404 and nothing happens', function (string $provider) {
    $user = User::factory()->create();
    $link = webhookActiveLink($user, MessengerProvider::from($provider));

    Messenger::webhook($this, $provider, Messenger::update('555', "/start {$link['token']}"), 'not-the-secret')
        ->assertNotFound();

    expect(MessengerAccount::count())->toBe(0);
    Queue::assertNothingPushed();
})->with(['telegram', 'bale']);

test('telegram requests must carry the secret token header too', function () {
    $user = User::factory()->create();
    $link = webhookActiveLink($user);

    Messenger::webhook($this, 'telegram', Messenger::update('555', "/start {$link['token']}"), null, [])
        ->assertNotFound();

    Messenger::webhook($this, 'telegram', Messenger::update('555', "/start {$link['token']}"), null, ['X-Telegram-Bot-Api-Secret-Token' => 'wrong'])
        ->assertNotFound();

    expect(MessengerAccount::count())->toBe(0);
});

test('an unknown messenger in the url is a 404', function () {
    postJson('/webhooks/signal/' . Messenger::TELEGRAM_SECRET, Messenger::update('555', '/start'))->assertNotFound();
});

test('a bot without settings does not answer webhooks at all', function () {
    config(['messenger.bots.bale.webhook_secret' => null]);

    Messenger::webhook($this, 'bale', Messenger::update('555', '/start'), Messenger::BALE_SECRET)->assertNotFound();
});

test('webhook requests never create a session or set cookies', function () {
    $response = Messenger::webhook($this, 'telegram', Messenger::update('555', '/start'))->assertOk();

    expect($response->headers->getCookies())->toBeEmpty();
});

// ------------------------------------------------------------------
// اتصال حساب
// ------------------------------------------------------------------

test('linking through the bot connects the account, deletes the token and sends the success message', function (string $provider) {
    $user = User::factory()->create();
    $link = webhookActiveLink($user, MessengerProvider::from($provider));

    Messenger::webhook($this, $provider, Messenger::update('555', "/start {$link['token']}", username: 'sara_tg'))
        ->assertOk()
        ->assertJson(['ok' => true]);

    assertDatabaseHas('messenger_accounts', [
        'user_id' => $user->id,
        'provider' => $provider,
        'chat_id' => '555',
        'username' => 'sara_tg',
    ]);

    // توکن مصرف‌شده از دیتابیس حذف شده
    expect(MessengerLinkToken::count())->toBe(0);

    Queue::assertPushed(SendBotMessage::class, 1);
    Queue::assertPushed(SendBotMessage::class, fn (SendBotMessage $job) => $job->provider->value === $provider
        && $job->chatId === '555'
        && $job->text === MessengerTemplates::render('bot.linked'));
})->with(['telegram', 'bale']);

test('a used link can never be used again, not even by the same person', function () {
    $user = User::factory()->create();
    $link = webhookActiveLink($user);

    Messenger::webhook($this, 'telegram', Messenger::update('555', "/start {$link['token']}"))->assertOk();

    // همون لینک، از یه حساب دیگه
    Messenger::webhook($this, 'telegram', Messenger::update('999', "/start {$link['token']}"))->assertOk();

    expect(MessengerAccount::sole()->chat_id)->toBe('555');
    assertDatabaseMissing('messenger_accounts', ['chat_id' => '999']);
    assertBotReplied('999', 'bot.invalid_token');
});

test('after a successful link the user gets a brand new link on the next request', function () {
    $user = User::factory()->create();
    $first = webhookActiveLink($user);

    Messenger::webhook($this, 'telegram', Messenger::update('555', "/start {$first['token']}"))->assertOk();

    $second = webhookActiveLink($user);

    expect($second['token'])->not->toBe($first['token'])
        ->and(MessengerLinkToken::count())->toBe(1);
});

test('an expired link does not link anything and the bot says so', function () {
    $user = User::factory()->create();
    $link = webhookActiveLink($user);

    $this->travel(31)->minutes();

    Messenger::webhook($this, 'telegram', Messenger::update('555', "/start {$link['token']}"))->assertOk();

    expect(MessengerAccount::count())->toBe(0);
    assertBotReplied('555', 'bot.invalid_token');
    Queue::assertPushed(SendBotMessage::class, fn (SendBotMessage $job) => str_contains($job->text, 'منقضی'));
});

test('guessed or malformed tokens link nothing', function (string $text) {
    Messenger::webhook($this, 'telegram', Messenger::update('555', $text))->assertOk();

    expect(MessengerAccount::count())->toBe(0);
    assertBotReplied('555', 'bot.invalid_token');
})->with([
    'unknown but well formed token' => ['/start ' . str_repeat('a', 48)],
    'too short' => ['/start abc'],
    'illegal characters' => ['/start abc!@#$%^&*()abcdefghijkl'],
]);

// ------------------------------------------------------------------
// /start بدون توکن یا هر متن دیگه
// ------------------------------------------------------------------

test('a start command without token or any other text gets the welcome message', function (string $text) {
    Messenger::webhook($this, 'telegram', Messenger::update('555', $text))->assertOk();

    expect(MessengerAccount::count())->toBe(0);
    Queue::assertPushed(SendBotMessage::class, 1);
    assertBotReplied('555', 'bot.welcome');
    Queue::assertPushed(SendBotMessage::class, fn (SendBotMessage $job) => str_contains($job->text, 'https://behnamchef.com'));
})->with([
    'plain start' => ['/start'],
    'start with the bot name' => ['/start@mrchef_test_bot'],
    'start with trailing space' => ['/start '],
    'random text' => ['سلام'],
    'a token without the command' => [str_repeat('a', 48)],
]);

test('someone who is already connected is told so, whatever he writes', function (string $text, string $provider) {
    $user = User::factory()->create();
    Messenger::link($user, $provider, '555');

    Messenger::webhook($this, $provider, Messenger::update('555', $text))->assertOk();

    Queue::assertPushed(SendBotMessage::class, 1);
    assertBotReplied('555', 'bot.already_connected');
    expect($user->messengerAccounts()->count())->toBe(1);
})->with([
    'telegram start' => ['/start', 'telegram'],
    'telegram text' => ['سلام', 'telegram'],
    'bale start' => ['/start', 'bale'],
    'bale text' => ['سلام', 'bale'],
]);

test('the connected message is only for the connected chat and messenger', function () {
    $user = User::factory()->create();
    Messenger::link($user, 'telegram', '555');

    // همین شناسه روی بله، یا شناسه‌ی دیگه روی تلگرام: متصل نیست
    Messenger::webhook($this, 'bale', Messenger::update('555', '/start'))->assertOk();
    Messenger::webhook($this, 'telegram', Messenger::update('666', '/start'))->assertOk();

    Queue::assertPushed(SendBotMessage::class, 2);
    Queue::assertNotPushed(SendBotMessage::class, fn (SendBotMessage $job) => $job->text === MessengerTemplates::render('bot.already_connected'));
});

test('group and channel chats are ignored silently', function (string $chatType) {
    $user = User::factory()->create();
    $link = webhookActiveLink($user);

    Messenger::webhook($this, 'telegram', Messenger::update('555', "/start {$link['token']}", $chatType))->assertOk();
    Messenger::webhook($this, 'telegram', Messenger::update('555', 'سلام', $chatType))->assertOk();

    expect(MessengerAccount::count())->toBe(0);
    Queue::assertNothingPushed();
})->with(['group', 'supergroup', 'channel']);

test('empty or unrelated updates are accepted and ignored', function () {
    Messenger::webhook($this, 'telegram', [])->assertOk();
    Messenger::webhook($this, 'telegram', ['update_id' => 1, 'callback_query' => ['id' => 'x']])->assertOk();
    Messenger::webhook($this, 'telegram', ['message' => ['chat' => ['id' => ['bad'], 'type' => 'private'], 'text' => '/start']])->assertOk();

    Queue::assertNothingPushed();
});

test('a chat can not spam the bot: only ten messages per minute are answered', function () {
    foreach (range(1, 12) as $i) {
        Messenger::webhook($this, 'telegram', Messenger::update('900', 'سلام'))->assertOk();
    }

    Queue::assertPushedTimes(SendBotMessage::class, 10);
});

// ------------------------------------------------------------------
// یک حساب پیام‌رسان = حداکثر یک کاربر سایت، و هیچ اتصال تکراری
// ------------------------------------------------------------------

test('a messenger account that already belongs to another user can not be linked again', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    Messenger::link($owner, 'telegram', '555');
    $link = webhookActiveLink($other);

    Messenger::webhook($this, 'telegram', Messenger::update('555', "/start {$link['token']}"))->assertOk();

    expect(MessengerAccount::where('provider', 'telegram')->where('chat_id', '555')->sole()->user_id)->toBe($owner->id)
        ->and($other->messengerAccounts()->count())->toBe(0)
        // لینک مصرف نشده؛ کاربر می‌تونه با یه حساب دیگه تا قبل از انقضا امتحان کنه
        ->and(MessengerLinkToken::count())->toBe(1);
    assertBotReplied('555', 'bot.chat_taken');
});

test('the same chat id may exist on different messengers for different users', function () {
    $telegramUser = User::factory()->create();
    $baleUser = User::factory()->create();
    Messenger::link($telegramUser, 'telegram', '555');
    $link = webhookActiveLink($baleUser, MessengerProvider::Bale);

    Messenger::webhook($this, 'bale', Messenger::update('555', "/start {$link['token']}"))->assertOk();

    assertDatabaseHas('messenger_accounts', ['user_id' => $baleUser->id, 'provider' => 'bale', 'chat_id' => '555']);
});

test('linking the same account again creates no duplicate, consumes the link and says it is connected', function () {
    $user = User::factory()->create();
    Messenger::link($user, 'telegram', '555');
    $link = webhookActiveLink($user);

    Messenger::webhook($this, 'telegram', Messenger::update('555', "/start {$link['token']}"))->assertOk();

    expect($user->messengerAccounts()->count())->toBe(1)
        ->and(MessengerAccount::count())->toBe(1)
        ->and(MessengerLinkToken::count())->toBe(0);

    Queue::assertPushed(SendBotMessage::class, 1);
    assertBotReplied('555', 'bot.already_connected');
});

// ------------------------------------------------------------------
// تغییر حساب
// ------------------------------------------------------------------

test('changing the account replaces the old one only after the new account confirms in the bot', function () {
    $user = User::factory()->create();
    Messenger::link($user, 'telegram', '111', 'old_tg');
    $link = webhookActiveLink($user);

    // لینک گرفته شده ولی هنوز باز نشده: حساب قبلی معتبره
    expect($user->messengerAccounts()->sole()->chat_id)->toBe('111');

    Messenger::webhook($this, 'telegram', Messenger::update('222', "/start {$link['token']}", username: 'new_tg'))->assertOk();

    $account = $user->messengerAccounts()->sole(); // هنوز دقیقاً یک ردیف
    expect($account->chat_id)->toBe('222')
        ->and($account->username)->toBe('new_tg')
        ->and(MessengerLinkToken::count())->toBe(0);

    assertBotReplied('222', 'bot.linked');
    // حساب قبلی هم باخبر میشه
    assertBotReplied('111', 'bot.unlinked');
});

test('an expired or invalid change request leaves the old account untouched', function () {
    $user = User::factory()->create();
    Messenger::link($user, 'telegram', '111', 'old_tg');
    $link = webhookActiveLink($user);

    $this->travel(31)->minutes();

    Messenger::webhook($this, 'telegram', Messenger::update('222', "/start {$link['token']}"))->assertOk();

    expect($user->messengerAccounts()->sole()->chat_id)->toBe('111');
});

test('changing to an account that belongs to someone else keeps the old account', function () {
    $user = User::factory()->create();
    $stranger = User::factory()->create();
    Messenger::link($user, 'telegram', '111');
    Messenger::link($stranger, 'telegram', '222');
    $link = webhookActiveLink($user);

    Messenger::webhook($this, 'telegram', Messenger::update('222', "/start {$link['token']}"))->assertOk();

    expect($user->messengerAccounts()->sole()->chat_id)->toBe('111')
        ->and($stranger->messengerAccounts()->sole()->chat_id)->toBe('222');
});

test('a failure in the middle of a replacement rolls everything back and keeps the link usable', function () {
    $user = User::factory()->create();
    Messenger::link($user, 'telegram', '111', 'old_tg');
    $link = webhookActiveLink($user);

    MessengerAccount::updating(fn () => throw new RuntimeException('database went away'));

    try {
        app(MessengerLinkService::class)->confirm(
            MessengerProvider::Telegram,
            $link['token'],
            new IncomingMessage('222', 'private', '/start', 'new_tg')
        );
        $this->fail('the failure should have been thrown');
    } catch (RuntimeException $e) {
        expect($e->getMessage())->toBe('database went away');
    } finally {
        MessengerAccount::flushEventListeners();
    }

    // نه حساب عوض شده، نه لینک مصرف شده
    expect($user->messengerAccounts()->sole()->chat_id)->toBe('111')
        ->and(MessengerLinkToken::count())->toBe(1);

    // و کاربر می‌تونه با همون لینک دوباره امتحان کنه
    $retry = app(MessengerLinkService::class)->confirm(
        MessengerProvider::Telegram,
        $link['token'],
        new IncomingMessage('222', 'private', '/start', 'new_tg')
    );

    expect($retry->status)->toBe(LinkStatus::Linked)
        ->and($retry->previousChatId)->toBe('111')
        ->and($user->messengerAccounts()->sole()->chat_id)->toBe('222')
        ->and(MessengerLinkToken::count())->toBe(0);
});

<?php

use App\Enums\LinkStatus;
use App\Enums\MessengerProvider;
use App\Models\MessengerLinkToken;
use App\Models\User;
use App\Services\Messenger\IncomingMessage;
use App\Services\Messenger\MessengerLinkService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Messenger;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

beforeEach(function () {
    $this->withoutVite();
    Messenger::configure();
});

/** همون درخواستی که با هر بار باز شدن مودال از مرورگر میاد */
function messengerLinkRequest(User $user, string $provider = 'telegram')
{
    return actingAs($user)->postJson(route('dashboard.messengers.link', $provider));
}

function messengerTokenOf(string $url): string
{
    return Str::after($url, '?start=');
}

// ------------------------------------------------------------------
// ساخت لینک
// ------------------------------------------------------------------

test('the first request creates the link: a hash for lookup and an encrypted token for display', function (string $provider, string $expectedPrefix) {
    $user = User::factory()->create();

    $response = messengerLinkRequest($user, $provider)
        ->assertOk()
        ->assertJsonStructure(['url', 'expires_in']);

    $url = $response->json('url');
    expect($url)->toStartWith($expectedPrefix);

    $rawToken = messengerTokenOf($url);
    // ۱۹۲ بیت تصادفی، فقط کاراکترهای مجاز برای پارامتر start تلگرام/بله
    expect($rawToken)->toMatch('/^[a-f0-9]{48}$/');

    $stored = MessengerLinkToken::sole();

    expect($stored->token_hash)->toBe(hash('sha256', $rawToken))
        ->and($stored->token)->toBe($rawToken)
        ->and($stored->user_id)->toBe($user->id)
        ->and($stored->provider->value)->toBe($provider)
        // زمان اعتبار ۳۰ دقیقه
        ->and($stored->expires_at->between(now()->addMinutes(29), now()->addMinutes(31)))->toBeTrue();

    expect($response->json('expires_in'))->toBeBetween(29 * 60, 30 * 60);

    // خودِ توکن توی دیتابیس به‌صورت متن ساده ذخیره نشده
    $column = DB::table('messenger_link_tokens')->value('token');
    expect($column)->not->toBe($rawToken)->and($column)->not->toContain($rawToken);
})->with([
    'telegram' => ['telegram', 'https://t.me/mrchef_test_bot?start='],
    'bale' => ['bale', 'https://ble.ir/mrchef_bale_bot?start='],
]);

test('clicking activate many times returns the very same link and never creates another token', function () {
    $user = User::factory()->create();

    $urls = [];
    foreach (range(1, 5) as $click) {
        $urls[] = messengerLinkRequest($user)->assertOk()->json('url');
    }

    expect(array_unique($urls))->toHaveCount(1)
        ->and(MessengerLinkToken::count())->toBe(1);
});

test('closing and reopening the modal later, while the link is still valid, shows the same link', function () {
    $user = User::factory()->create();

    $first = messengerLinkRequest($user)->json('url');

    $this->travel(29)->minutes();

    $second = messengerLinkRequest($user)->assertOk();

    expect($second->json('url'))->toBe($first)
        ->and($second->json('expires_in'))->toBeBetween(1, 60)
        ->and(MessengerLinkToken::count())->toBe(1);
});

test('after the link has expired the next click creates a new one, in the same row', function () {
    $user = User::factory()->create();
    $links = app(MessengerLinkService::class);

    $first = messengerLinkRequest($user)->json('url');

    $this->travel(31)->minutes();

    $second = messengerLinkRequest($user)->assertOk()->json('url');

    expect($second)->not->toBe($first)
        ->and(MessengerLinkToken::count())->toBe(1)
        ->and(MessengerLinkToken::sole()->expires_at->isFuture())->toBeTrue();

    // لینک قدیمی (منقضی‌شده) دیگه هیچ کاری نمی‌کنه
    $result = $links->confirm(MessengerProvider::Telegram, messengerTokenOf($first), new IncomingMessage('1', 'private', '/start', 'x'));

    expect($result->status)->toBe(LinkStatus::InvalidToken);
});

test('an expired link can not be used even before a new one is requested', function () {
    $user = User::factory()->create();
    $links = app(MessengerLinkService::class);
    $link = $links->activeLink($user, MessengerProvider::Telegram);

    $this->travel(31)->minutes();

    $result = $links->confirm(MessengerProvider::Telegram, $link['token'], new IncomingMessage('555', 'private', '/start', 'x'));

    expect($result->status)->toBe(LinkStatus::InvalidToken)
        ->and($user->messengerAccounts()->count())->toBe(0);
});

test('every user and every messenger has exactly one link of its own', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $links = [];
    foreach (range(1, 2) as $round) {
        $links['a-telegram'] = messengerLinkRequest($userA, 'telegram')->json('url');
        $links['a-bale'] = messengerLinkRequest($userA, 'bale')->json('url');
        $links['b-telegram'] = messengerLinkRequest($userB, 'telegram')->json('url');
    }

    expect(array_unique($links))->toHaveCount(3)
        ->and(MessengerLinkToken::count())->toBe(3);
});

test('a lost insert race is retried and ends with exactly one link', function () {
    $user = User::factory()->create();
    $attempts = 0;

    // شبیه‌سازی: درخواست هم‌زمانِ دیگه‌ای همین لحظه ردیف رو ساخته و unique دیتابیس نفر دوم رو رد می‌کنه
    MessengerLinkToken::creating(function () use (&$attempts) {
        if (++$attempts === 1) {
            throw new UniqueConstraintViolationException(
                'sqlite',
                'insert into "messenger_link_tokens" ...',
                [],
                new RuntimeException('UNIQUE constraint failed: messenger_link_tokens.user_id, messenger_link_tokens.provider')
            );
        }
    });

    try {
        $link = app(MessengerLinkService::class)->activeLink($user, MessengerProvider::Telegram);
    } finally {
        MessengerLinkToken::flushEventListeners();
    }

    expect($attempts)->toBe(2)
        ->and(MessengerLinkToken::count())->toBe(1)
        ->and($link['url'])->toStartWith('https://t.me/');
});

test('the database itself allows only one token per user and messenger', function () {
    $user = User::factory()->create();
    app(MessengerLinkService::class)->activeLink($user, MessengerProvider::Telegram);

    expect(fn () => MessengerLinkToken::create([
        'user_id' => $user->id,
        'provider' => 'telegram',
        'token' => 'another',
        'token_hash' => hash('sha256', 'another'),
        'expires_at' => now()->addMinutes(5),
    ]))->toThrow(UniqueConstraintViolationException::class);
});

test('a stored token that can no longer be decrypted is replaced instead of breaking the page', function () {
    $user = User::factory()->create();
    $links = app(MessengerLinkService::class);
    $first = $links->activeLink($user, MessengerProvider::Telegram);

    // مثلاً APP_KEY عوض شده
    DB::table('messenger_link_tokens')->update(['token' => 'not-a-valid-encrypted-payload']);

    $second = $links->activeLink($user, MessengerProvider::Telegram);

    expect($second['token'])->not->toBe($first['token'])
        ->and(MessengerLinkToken::count())->toBe(1);
});

test('a link token of one messenger can not be used on the other', function () {
    $user = User::factory()->create();
    $links = app(MessengerLinkService::class);

    $telegram = $links->activeLink($user, MessengerProvider::Telegram);

    $result = $links->confirm(MessengerProvider::Bale, $telegram['token'], new IncomingMessage('1', 'private', '/start', 'x'));

    expect($result->status)->toBe(LinkStatus::InvalidToken)
        ->and($user->messengerAccounts()->count())->toBe(0);
});

// ------------------------------------------------------------------
// دسترسی و خطاها
// ------------------------------------------------------------------

test('guests can not request a link', function () {
    postJson(route('dashboard.messengers.link', 'telegram'))->assertUnauthorized();

    expect(MessengerLinkToken::count())->toBe(0);
});

test('an unknown messenger is a 404', function () {
    actingAs(User::factory()->create())->postJson('/dashboard/notifications/signal/link')->assertNotFound();

    expect(MessengerLinkToken::count())->toBe(0);
});

test('a messenger without bot settings can not be linked', function () {
    config(['messenger.bots.telegram.token' => null]);

    messengerLinkRequest(User::factory()->create())
        ->assertStatus(503)
        ->assertJsonStructure(['message']);

    expect(MessengerLinkToken::count())->toBe(0);
});

test('link requests are rate limited per user', function () {
    $user = User::factory()->create();

    foreach (range(1, 10) as $attempt) {
        messengerLinkRequest($user)->assertOk();
    }

    messengerLinkRequest($user)
        ->assertStatus(429)
        ->assertJsonStructure(['message', 'retry_after']);
});

// ------------------------------------------------------------------
// بدون polling و رفرش خودکار
// ------------------------------------------------------------------

test('there is no status endpoint to poll any more', function () {
    actingAs(User::factory()->create())->getJson('/dashboard/notifications/status')->assertNotFound();
});

test('the modal script has no polling, timers or automatic reload', function () {
    $script = file_get_contents(resource_path('js/dashboard/messengers.js'));

    expect($script)
        ->not->toContain('setInterval')
        ->not->toContain('location.reload')
        ->not->toContain('axios.get');
});

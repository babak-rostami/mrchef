<?php

use App\Models\User;
use Tests\Support\Messenger;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->withoutVite();
    Messenger::configure();
});

// ------------------------------------------------------------------
// صفحه‌ی «اعلان‌ها و راه‌های ارتباطی»
// ------------------------------------------------------------------

test('the notifications page shows both messengers as not connected for a new user', function () {
    actingAs(User::factory()->create())->get(route('dashboard.notifications'))
        ->assertOk()
        ->assertSee('ارتباطی')
        ->assertSee('متصل نشده')
        ->assertSee('data-messenger-open="telegram"', false)
        ->assertSee('data-messenger-open="bale"', false)
        ->assertSee('data-link-url="' . route('dashboard.messengers.link', 'telegram') . '"', false)
        ->assertSee('data-link-url="' . route('dashboard.messengers.link', 'bale') . '"', false)
        ->assertDontSee('تغییر حساب');
});

test('a connected messenger shows its status and offers changing the account instead of activating', function () {
    $user = User::factory()->create();
    Messenger::link($user, 'telegram', '555', 'sara_tg');

    actingAs($user)->get(route('dashboard.notifications'))
        ->assertOk()
        ->assertSee('متصل شده')
        ->assertSee('@sara_tg')
        ->assertSee('تغییر حساب');
});

test('only the connected messenger turns into change-account, the other stays activatable', function () {
    $user = User::factory()->create();
    Messenger::link($user, 'bale', '777');

    $html = actingAs($user)->get(route('dashboard.notifications'))->assertOk()->getContent();

    expect(substr_count($html, 'تغییر حساب'))->toBeGreaterThanOrEqual(1)
        ->and($html)->toContain('متصل نشده')
        ->and($html)->toContain('متصل شده');
});

test('the modal explains both ways to connect, including Saved Messages for telegram', function () {
    actingAs(User::factory()->create())->get(route('dashboard.notifications'))
        ->assertOk()
        ->assertSee('ورود به ربات تلگرام')
        ->assertSee('ورود به ربات بله')
        ->assertSee('کپی لینک')
        ->assertSee('Saved Messages');
});

test('a messenger without bot settings can not be activated from the page', function () {
    config(['messenger.bots.bale.token' => null]);

    actingAs(User::factory()->create())->get(route('dashboard.notifications'))
        ->assertOk()
        ->assertSee('data-messenger-open="telegram"', false)
        ->assertDontSee('data-messenger-open="bale"', false)
        ->assertDontSee('data-messenger-modal="bale"', false);
});

test('the dashboard menu links to the notifications page', function () {
    actingAs(User::factory()->create())->get(route('dashboard.index'))
        ->assertOk()
        ->assertSee('href="' . route('dashboard.notifications') . '"', false);
});

// ------------------------------------------------------------------
// هشدار «اعلان‌های شما فعال نیستند»
// ------------------------------------------------------------------

test('the inactive-notifications alert shows on every dashboard page while nothing is connected', function () {
    $user = User::factory()->create();

    foreach (['dashboard.index', 'dashboard.edit', 'dashboard.comments'] as $name) {
        actingAs($user)->get(route($name))
            ->assertOk()
            ->assertSee('فعال نیستند')
            ->assertSee('حساب تلگرام یا بله خود را متصل کنید')
            ->assertSee('تنظیم روش')
            ->assertSee('href="' . route('dashboard.notifications') . '"', false);
    }
});

test('the alert disappears as soon as either telegram or bale is connected', function (string $provider) {
    $user = User::factory()->create();
    Messenger::link($user, $provider);

    foreach (['dashboard.index', 'dashboard.edit', 'dashboard.comments'] as $name) {
        actingAs($user)->get(route($name))
            ->assertOk()
            ->assertDontSee('فعال نیستند');
    }
})->with(['telegram', 'bale']);

test('the alert is not shown on the notifications page itself', function () {
    actingAs(User::factory()->create())->get(route('dashboard.notifications'))
        ->assertOk()
        ->assertDontSee('فعال نیستند');
});

test('the alert and the unverified-email alert are independent', function () {
    $user = User::factory()->unverified()->create();

    actingAs($user)->get(route('dashboard.index'))
        ->assertSee('ارسال ایمیل فعال‌سازی')
        ->assertSee('فعال نیستند');

    Messenger::link($user, 'telegram');

    actingAs($user)->get(route('dashboard.index'))
        ->assertSee('ارسال ایمیل فعال‌سازی')
        ->assertDontSee('فعال نیستند');
});

test('an admin uses the same user dashboard and gets the same alert', function () {
    actingAs(User::factory()->admin()->create())->get(route('dashboard.index'))
        ->assertOk()
        ->assertSee('فعال نیستند');
});

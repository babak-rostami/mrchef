<?php

use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use App\Services\EmailVerificationService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

beforeEach(function () {
    $this->withoutVite();
    config(['auth.verification.resend_after' => 120]);
});

/** لینک امضاشده‌ی استاندارد لاراول (همون چیزی که VerifyEmail می‌سازه) */
function verificationLinkFor(User $user, ?string $email = null, $expiresAt = null): string
{
    return URL::temporarySignedRoute('verification.verify', $expiresAt ?? now()->addMinutes(60), [
        'id' => $user->getKey(),
        'hash' => sha1($email ?? $user->email),
    ]);
}

// ------------------------------------------------------------------
// ارسال ایمیل (AJAX)
// ------------------------------------------------------------------

test('an unverified user can request the verification email', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    actingAs($user)->postJson(route('dashboard.email-verification.send'))
        ->assertOk()
        ->assertJson(['retry_after' => 120]);

    Notification::assertSentToTimes($user, VerifyEmailNotification::class, 1);
});

test('fast repeated clicks send only one email and report the remaining time from the server', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();
    $url = route('dashboard.email-verification.send');

    actingAs($user)->postJson($url)->assertOk();
    $second = actingAs($user)->postJson($url);

    $second->assertStatus(429)->assertJsonStructure(['message', 'retry_after']);
    expect($second->json('retry_after'))->toBeBetween(1, 120)
        ->and($second->headers->get('Retry-After'))->not->toBeNull();

    Notification::assertSentToTimes($user, VerifyEmailNotification::class, 1);
});

test('the remaining cooldown survives a page refresh because it lives on the server', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    actingAs($user)->postJson(route('dashboard.email-verification.send'))->assertOk();

    actingAs($user)->get(route('dashboard.index'))
        ->assertViewHas('emailVerifyRemaining', fn($remaining) => $remaining > 0 && $remaining <= 120);
});

test('the email can be requested again once the interval has passed', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();
    $url = route('dashboard.email-verification.send');

    actingAs($user)->postJson($url)->assertOk();

    $this->travel(121)->seconds();

    actingAs($user)->postJson($url)->assertOk();

    Notification::assertSentToTimes($user, VerifyEmailNotification::class, 2);
});

test('nothing is sent for an already verified email', function () {
    Notification::fake();
    $user = User::factory()->create();

    actingAs($user)->postJson(route('dashboard.email-verification.send'))
        ->assertStatus(409)
        ->assertJson(['verified' => true]);

    Notification::assertNothingSent();
});

test('a concurrent request is rejected while another one is being processed', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    // شبیه‌سازی درخواست هم‌زمانِ در حال پردازش (مثلاً از تب یا مرورگر دیگه)
    $lock = Cache::lock(EmailVerificationService::lockKey($user), 30);
    expect($lock->get())->toBeTrue();

    actingAs($user)->postJson(route('dashboard.email-verification.send'))->assertStatus(429);

    Notification::assertNothingSent();
});

test('a failed send is reported honestly and does not start the cooldown', function () {
    $user = User::factory()->unverified()->create();
    $url = route('dashboard.email-verification.send');

    Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('smtp down: secret details'));

    $response = actingAs($user)->postJson($url)->assertStatus(503);

    expect($response->getContent())->not->toContain('smtp')->not->toContain('secret');

    // چون ارسال شکست خورد، cooldown ثبت نشده و کاربر می‌تونه دوباره تلاش کنه
    Notification::fake();
    actingAs($user)->postJson($url)->assertOk();
    Notification::assertSentToTimes($user, VerifyEmailNotification::class, 1);
});

test('after changing the email the new address can be verified without waiting for the old cooldown', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create(['email' => 'old@example.com']);
    $url = route('dashboard.email-verification.send');

    actingAs($user)->postJson($url)->assertOk();

    $user->update(['email' => 'new@example.com']);

    actingAs($user)->postJson($url)->assertOk();

    Notification::assertSentToTimes($user, VerifyEmailNotification::class, 2);
});

test('the verification email has the required content and a standard signed link', function () {
    $user = User::factory()->unverified()->create(['name' => 'سارا']);

    $html = (string) (new VerifyEmailNotification())->toMail($user)->render();

    expect($html)
        ->toContain('فعال‌سازی ایمیل')
        ->toContain('تأیید ایمیل')
        ->toContain('سارا')
        ->toContain('/email/verify/' . $user->id . '/')
        ->toContain('اگر دکمه فعال‌سازی کار نکرد، لینک زیر را در مرورگر خود کپی کنید.');
});

// ------------------------------------------------------------------
// کلیک روی لینک تایید
// ------------------------------------------------------------------

test('a valid link verifies the email of the logged-in owner', function () {
    Event::fake([Verified::class]);
    $user = User::factory()->unverified()->create();

    actingAs($user)->get(verificationLinkFor($user))
        ->assertRedirect(route('dashboard.index'))
        ->assertSessionHas('success');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    Event::assertDispatched(Verified::class);
});

test('clicking the link again is harmless', function () {
    $user = User::factory()->unverified()->create();
    $link = verificationLinkFor($user);

    actingAs($user)->get($link)->assertSessionHas('success');
    actingAs($user)->get($link)->assertRedirect(route('dashboard.index'))->assertSessionHas('info');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('an expired link is rejected with a readable message', function () {
    $user = User::factory()->unverified()->create();

    actingAs($user)->get(verificationLinkFor($user, null, now()->subMinute()))
        ->assertRedirect(route('dashboard.index'))
        ->assertSessionHas('error');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('a tampered link is rejected', function () {
    $user = User::factory()->unverified()->create();
    $tampered = str_replace('signature=', 'signature=x', verificationLinkFor($user));

    actingAs($user)->get($tampered)->assertSessionHas('error');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('a link that belongs to another user never verifies anything', function () {
    $owner = User::factory()->unverified()->create();
    $other = User::factory()->unverified()->create();

    actingAs($other)->get(verificationLinkFor($owner))->assertSessionHas('error');

    expect($owner->fresh()->hasVerifiedEmail())->toBeFalse()
        ->and($other->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('a link issued for the old email is useless after the email changed', function () {
    $user = User::factory()->unverified()->create(['email' => 'old@example.com']);
    $oldLink = verificationLinkFor($user);

    $user->update(['email' => 'changed@example.com']);

    actingAs($user)->get($oldLink)->assertSessionHas('error');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

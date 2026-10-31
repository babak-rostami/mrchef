<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\put;

beforeEach(fn() => $this->withoutVite());

function profilePayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'علی رضایی',
        'phone' => '09123456789',
        'about' => 'آشپزی رو دوست دارم',
    ], $overrides);
}

test('email and username are stored lowercase', function () {
    $user = User::factory()->create(['email' => 'Ali@Example.COM', 'username' => 'BaBak']);

    expect($user->fresh()->email)->toBe('ali@example.com')
        ->and($user->fresh()->username)->toBe('babak');
});

test('a user can update their own info and is marked for admin review', function () {
    $user = User::factory()->create(['name' => 'نام قدیمی', 'phone' => null, 'about' => null]);

    actingAs($user)->put(route('dashboard.profile.update'), profilePayload())
        ->assertRedirect(route('dashboard.edit'))
        ->assertSessionHas('success')
        ->assertSessionHasNoErrors();

    $fresh = $user->fresh();

    expect($fresh->name)->toBe('علی رضایی')
        ->and($fresh->phone)->toBe('09123456789')
        ->and($fresh->about)->toBe('آشپزی رو دوست دارم')
        ->and($fresh->profile_review_status)->toBe(User::PROFILE_REVIEW_PENDING)
        ->and($fresh->profile_changed_at)->not->toBeNull();
});

test('submitting identical data changes nothing and does not flag the user for review', function () {
    $user = User::factory()->create(['name' => 'علی رضایی', 'phone' => '09123456789', 'about' => 'آشپزی رو دوست دارم']);

    actingAs($user)->put(route('dashboard.profile.update'), profilePayload())
        ->assertRedirect(route('dashboard.edit'))
        ->assertSessionHas('info');

    expect($user->fresh()->profile_review_status)->toBe(User::PROFILE_REVIEW_NONE);
});

test('a verified email can not be changed', function () {
    $user = User::factory()->create(['email' => 'old@example.com']);

    actingAs($user)->put(route('dashboard.profile.update'), profilePayload(['email' => 'other@example.com']))
        ->assertSessionHasErrors('email');

    expect($user->fresh()->email)->toBe('old@example.com');
});

test('an unverified user can change the email, which is stored lowercase and stays unverified', function () {
    $user = User::factory()->unverified()->create(['email' => 'old@example.com']);

    actingAs($user)->put(route('dashboard.profile.update'), profilePayload(['email' => 'New@Example.COM']))
        ->assertSessionHas('success');

    $fresh = $user->fresh();

    expect($fresh->email)->toBe('new@example.com')
        ->and($fresh->hasVerifiedEmail())->toBeFalse();
});

test('an email or phone that belongs to another user is rejected, but the own values are fine', function () {
    User::factory()->create(['email' => 'taken@example.com', 'phone' => '09120000000']);
    $user = User::factory()->unverified()->create(['email' => 'mine@example.com', 'phone' => '09121111111']);

    actingAs($user)->put(route('dashboard.profile.update'), profilePayload(['email' => 'TAKEN@example.com']))
        ->assertSessionHasErrors('email');

    actingAs($user)->put(route('dashboard.profile.update'), profilePayload(['email' => 'mine@example.com', 'phone' => '09120000000']))
        ->assertSessionHasErrors('phone');

    actingAs($user)->put(route('dashboard.profile.update'), profilePayload(['email' => 'mine@example.com', 'phone' => '09121111111']))
        ->assertSessionHasNoErrors();
});

test('the phone number is normalized and validated', function () {
    $user = User::factory()->create(['phone' => null]);

    actingAs($user)->put(route('dashboard.profile.update'), profilePayload(['phone' => '۰۹۱۲ ۳۴۵ ۶۷۸۹']))
        ->assertSessionHasNoErrors();
    expect($user->fresh()->phone)->toBe('09123456789');

    actingAs($user)->put(route('dashboard.profile.update'), profilePayload(['phone' => '+989129998877']))
        ->assertSessionHasNoErrors();
    expect($user->fresh()->phone)->toBe('09129998877');

    actingAs($user)->put(route('dashboard.profile.update'), profilePayload(['phone' => '12345']))
        ->assertSessionHasErrors('phone');
});

test('invalid profile data is rejected', function (array $overrides, string $field) {
    $user = User::factory()->create();

    actingAs($user)->put(route('dashboard.profile.update'), profilePayload($overrides))
        ->assertSessionHasErrors($field);
})->with([
    'name missing' => [['name' => ''], 'name'],
    'name too short' => [['name' => 'ab'], 'name'],
    'name too long' => [['name' => str_repeat('ا', 51)], 'name'],
    'about too long' => [['about' => str_repeat('ب', 201)], 'about'],
]);

test('sensitive fields and other users can not be touched through the form', function () {
    $user = User::factory()->create(['status' => 1, 'username' => 'babak']);
    $other = User::factory()->create(['name' => 'دیگری']);

    actingAs($user)->put(route('dashboard.profile.update'), profilePayload([
        'status' => 0,
        'username' => 'hacked',
        'image' => 'evil.webp',
        'email_verified_at' => null,
        'profile_review_status' => 5,
        'password' => 'hacked123',
        'id' => $other->id,
        'user_id' => $other->id,
    ]))->assertSessionHasNoErrors();

    $fresh = $user->fresh();

    expect($fresh->status)->toBe(1)
        ->and($fresh->username)->toBe('babak')
        ->and($fresh->image)->toBeNull()
        ->and($fresh->hasVerifiedEmail())->toBeTrue()
        ->and($fresh->profile_review_status)->toBe(User::PROFILE_REVIEW_PENDING)
        ->and(Hash::check('password', $fresh->password))->toBeTrue()
        ->and($other->fresh()->name)->toBe('دیگری');
});

test('the edit page shows the email as read-only once it is verified', function () {
    actingAs(User::factory()->create())->get(route('dashboard.edit'))
        ->assertOk()
        ->assertDontSee('name="email"', false);

    actingAs(User::factory()->unverified()->create())->get(route('dashboard.edit'))
        ->assertOk()
        ->assertSee('name="email"', false);
});

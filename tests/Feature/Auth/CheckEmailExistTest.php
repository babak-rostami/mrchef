<?php

use App\Models\User;

use function Pest\Laravel\postJson;

// resources/js/user/check-email.js دقیقاً به همین کلیدها (exists / username / message)
// تکیه می‌کنه تا بین مودال لاگین و ثبت‌نام جابه‌جا بشه؛ تغییر ساختار پاسخ،
// مودال ورود رو بی‌صدا خراب می‌کنه.

test('an existing email is reported together with its username', function () {
    $user = User::factory()->create(['username' => 'babak']);

    postJson('/check-email-exist', ['email' => $user->email])
        ->assertOk()
        ->assertExactJson(['exists' => true, 'username' => 'babak']);
});

test('an unknown email is reported as not existing', function () {
    postJson('/check-email-exist', ['email' => 'nobody@example.com'])
        ->assertOk()
        ->assertExactJson(['exists' => false]);
});

test('a missing email is rejected with a readable message', function () {
    postJson('/check-email-exist', [])
        ->assertStatus(422)
        ->assertJson(['message' => 'ایمیل خود را وارد کنید']);
});

test('a malformed email is rejected with a readable message', function () {
    postJson('/check-email-exist', ['email' => 'not-an-email'])
        ->assertStatus(422)
        ->assertJson(['message' => 'فرمت ایمیل معتبر نیست']);
});

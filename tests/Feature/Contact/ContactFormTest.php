<?php

use App\Models\Contact;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(fn() => $this->withoutVite());

function validContactPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'علی محمدی',
        'body' => 'سلام، یه پیشنهاد برای رسپی‌های سایت دارم.',
    ], $overrides);
}

test('a visitor can send a message and it is stored as unread', function () {
    post(route('contact.store'), validContactPayload())
        ->assertRedirect()
        ->assertSessionHas('success');

    assertDatabaseHas('contacts', [
        'name' => 'علی محمدی',
        'body' => 'سلام، یه پیشنهاد برای رسپی‌های سایت دارم.',
        'is_read' => false,
    ]);
});

test('invalid messages are rejected and nothing is stored', function (array $overrides, string $field) {
    post(route('contact.store'), validContactPayload($overrides))
        ->assertSessionHasErrors($field);

    expect(Contact::count())->toBe(0);
})->with([
    'name too short' => [['name' => 'ab'], 'name'],
    'name missing' => [['name' => ''], 'name'],
    'name too long' => [['name' => str_repeat('ا', 61)], 'name'],
    'body too short' => [['body' => 'کوتاه'], 'body'],
    'body missing' => [['body' => ''], 'body'],
    'body too long' => [['body' => str_repeat('ب', 2001)], 'body'],
    // هانی‌پات: کاربر واقعی فیلد مخفی website رو پر نمی‌کنه، ربات‌ها می‌کنن
    'honeypot filled by a bot' => [['website' => 'http://spam.example'], 'website'],
]);

test('the contact page renders with its schema and the hidden honeypot field the validation relies on', function () {
    get(route('contact.show'))
        ->assertOk()
        ->assertSee('"@type":"ContactPage"', false)
        ->assertSee('name="website"', false);
});

<?php

use App\Models\Contact;
use App\Models\User;
use Database\Factories\ContactFactory;

use function Pest\Laravel\delete;
use function Pest\Laravel\get;

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->admin()->create());
});

test('the dashboard badge counts only unread messages', function () {
    ContactFactory::new()->count(3)->create();
    ContactFactory::new()->read()->create();

    get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('unreadMessagesCount', 3)
        ->assertSee('3 پیام جدید');
});

test('opening the messages list marks everything as read and clears the badge', function () {
    ContactFactory::new()->count(2)->create();

    get(route('admin.messages.index'))->assertOk();

    expect(Contact::where('is_read', false)->count())->toBe(0);

    get(route('admin.dashboard'))
        ->assertViewHas('unreadMessagesCount', 0)
        ->assertDontSee('پیام جدید');
});

test('an admin can delete a message without touching the others', function () {
    $doomed = ContactFactory::new()->create();
    $kept = ContactFactory::new()->create();

    delete(route('admin.messages.destroy', $doomed->id))->assertSessionHas('success');

    expect(Contact::find($doomed->id))->toBeNull()
        ->and(Contact::find($kept->id))->not->toBeNull();
});

test('deleting a message that does not exist reports an error and deletes nothing', function () {
    ContactFactory::new()->create();

    delete(route('admin.messages.destroy', 999999))->assertSessionHas('error');

    expect(Contact::count())->toBe(1);
});

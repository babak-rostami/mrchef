<?php

use App\Models\Comment;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Messenger;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

/*
| قول اصلی سیستم اعلان: هر خطایی توی اعلان (صف، کش، API پیام‌رسان) نباید عملیات اصلی سایت
| رو خراب کنه. این تست‌ها عمداً بدون Notification::fake اجرا میشن.
*/

beforeEach(function () {
    $this->withoutVite();
    Messenger::configure();

    $this->recipe = Recipe::factory()->published()->create();
    $this->author = User::factory()->create();
    Messenger::link($this->author, 'telegram', '4242');
    $this->comment = Comment::factory()->onRecipe($this->recipe)->create(['user_id' => $this->author->id]);
});

function failureIsolationReply(object $test): void
{
    actingAs(User::factory()->create())
        ->postJson(route('comment.store'), ['comment_id' => $test->comment->id, 'body' => 'پاسخ من'])
        ->assertOk();
}

test('a broken queue or notification system does not stop a reply from being saved', function () {
    Notification::shouldReceive('send')->andThrow(new RuntimeException('queue is down'));

    failureIsolationReply($this);

    expect(Comment::where('parent_id', $this->comment->id)->count())->toBe(1)
        ->and($this->comment->fresh()->reply_count)->toBe(1);
});

test('a telegram outage does not stop a reply from being saved', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'error_code' => 502, 'description' => 'Bad Gateway'], 502)]);

    failureIsolationReply($this);

    Http::assertSent(fn ($request) => str_contains($request->url(), '/sendMessage'));
    expect(Comment::where('parent_id', $this->comment->id)->count())->toBe(1);
});

test('a blocked bot or invalid chat is a quiet permanent failure', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'error_code' => 403, 'description' => 'Forbidden: bot was blocked by the user'], 403)]);

    failureIsolationReply($this);

    expect(Comment::where('parent_id', $this->comment->id)->count())->toBe(1);
});

test('a new comment reaches a connected admin through the real queue pipeline', function () {
    $admin = User::factory()->admin()->create();
    Messenger::link($admin, 'telegram', '5151');
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);

    actingAs(User::factory()->create())->postJson(route('comment.store'), [
        'object_page' => 'recipe',
        'object_id' => $this->recipe->id,
        'body' => 'یک نظر تازه',
    ])->assertOk();

    Http::assertSent(fn ($request) => $request['chat_id'] === '5151');
});

test('a failing notification does not break the contact form either', function () {
    $admin = User::factory()->admin()->create();
    Messenger::link($admin, 'telegram', '5151');
    Notification::shouldReceive('send')->andThrow(new RuntimeException('queue is down'));

    post(route('contact.store'), [
        'name' => 'علی محمدی',
        'body' => 'سلام، یه پیشنهاد برای رسپی‌های سایت دارم.',
    ])->assertSessionHas('success');

    expect(\App\Models\Contact::count())->toBe(1);
});

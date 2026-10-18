<?php

use App\Models\Comment;
use App\Models\Recipe;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

beforeEach(function () {
    $this->recipe = Recipe::factory()->published()->create();
});

test('a guest cannot comment and nothing is stored', function () {
    postJson(route('comment.store'), [
        'object_page' => 'recipe',
        'object_id' => $this->recipe->id,
        'body' => 'نظر مهمان',
    ])->assertUnauthorized();

    expect(Comment::count())->toBe(0);
});

test('a logged-in user can comment on a recipe and receives the rendered comment', function () {
    $user = User::factory()->create(['name' => 'سارا احمدی']);

    $response = actingAs($user)->postJson(route('comment.store'), [
        'object_page' => 'recipe',
        'object_id' => $this->recipe->id,
        'body' => 'من امتحان کردم، عالی شد',
    ]);

    $response->assertOk()->assertJson(['success' => true, 'is_reply' => false]);

    assertDatabaseHas('comments', [
        'commentable_id' => $this->recipe->id,
        'commentable_type' => Recipe::class,
        'user_id' => $user->id,
        'parent_id' => null,
        'reply_id' => null,
        'body' => 'من امتحان کردم، عالی شد',
    ]);

    // HTML آماده‌ی همین کامنت برای اضافه شدن بدون رفرش به صفحه
    expect($response->json('html'))
        ->toContain('من امتحان کردم، عالی شد')
        ->toContain('سارا احمدی');
});

test('a comment body is required', function (?string $body) {
    actingAs(User::factory()->create())->postJson(route('comment.store'), [
        'object_page' => 'recipe',
        'object_id' => $this->recipe->id,
        'body' => $body,
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.body.0', 'لطفاً نظر خود را وارد کنید.');

    expect(Comment::count())->toBe(0);
})->with([
    'empty' => [''],
    'only spaces' => ['   '],
    'null' => [null],
]);

test('commenting on a recipe that does not exist stores nothing', function () {
    actingAs(User::factory()->create())->postJson(route('comment.store'), [
        'object_page' => 'recipe',
        'object_id' => 999999,
        'body' => 'نظر روی رسپی ناموجود',
    ])->assertNotFound();

    expect(Comment::count())->toBe(0);
});

test('replying to a top-level comment stores a flat reply and bumps the parent counter', function () {
    $top = Comment::factory()->onRecipe($this->recipe)->create();
    $replier = User::factory()->create();

    $response = actingAs($replier)->postJson(route('comment.store'), [
        'comment_id' => $top->id,
        'body' => 'پاسخ من',
    ]);

    $response->assertOk()->assertJson([
        'success' => true,
        'is_reply' => true,
        'parent_id' => $top->id,
    ]);

    $reply = Comment::where('body', 'پاسخ من')->firstOrFail();

    // پاسخ‌ها هیچ‌وقت commentable ندارن؛ فقط parent_id بهشون وصله
    expect($reply->parent_id)->toBe($top->id)
        ->and($reply->reply_id)->toBeNull()
        ->and($reply->commentable_id)->toBeNull()
        ->and($reply->commentable_type)->toBeNull()
        ->and($reply->user_id)->toBe($replier->id);

    expect($top->fresh()->reply_count)->toBe(1);

    // اولین پاسخ: دکمه‌ی «مشاهده پاسخ‌ها» هنوز توی صفحه نیست و سرور باید تازه بسازدش
    expect($response->json('toggle_html'))->toContain("show-replies-btn-{$top->id}");
});

test('replying to a reply keeps the structure flat but remembers who was answered', function () {
    $author = User::factory()->create(['name' => 'علی رضایی']);
    $top = Comment::factory()->onRecipe($this->recipe)->create(['reply_count' => 1]);
    $firstReply = Comment::factory()->replyTo($top)->create(['user_id' => $author->id]);

    $response = actingAs(User::factory()->create())->postJson(route('comment.store'), [
        'comment_id' => $firstReply->id,
        'body' => 'من هم موافقم',
    ]);

    $second = Comment::where('body', 'من هم موافقم')->firstOrFail();

    // ساختار مسطح: parent_id همون کامنت اصلیه، reply_id همون پاسخیه که جوابش داده شده
    expect($second->parent_id)->toBe($top->id)
        ->and($second->reply_id)->toBe($firstReply->id);

    // شمارنده فقط روی کامنت اصلی بالا میره، نه روی پاسخی که بهش جواب دادن
    expect($top->fresh()->reply_count)->toBe(2)
        ->and($firstReply->fresh()->reply_count)->toBe(0);

    $response->assertJsonPath('parent_id', $top->id);
    expect($response->json('html'))->toContain('پاسخ به')->toContain('علی رضایی');
});

test('replying to a comment that does not exist is a validation error and stores nothing', function () {
    actingAs(User::factory()->create())->postJson(route('comment.store'), [
        'comment_id' => 999999,
        'body' => 'پاسخ به هیچ‌چیز',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['comment_id']);

    expect(Comment::count())->toBe(0);
});

test('user-supplied text is escaped in the returned html', function () {
    $response = actingAs(User::factory()->create())->postJson(route('comment.store'), [
        'object_page' => 'recipe',
        'object_id' => $this->recipe->id,
        'body' => '<script>alert(1)</script>',
    ])->assertOk();

    expect($response->json('html'))
        ->not->toContain('<script>alert(1)</script>')
        ->toContain('&lt;script&gt;');
});

test('the author and counters can not be forged through the request', function () {
    $me = User::factory()->create();
    $victim = User::factory()->create();

    actingAs($me)->postJson(route('comment.store'), [
        'object_page' => 'recipe',
        'object_id' => $this->recipe->id,
        'body' => 'نظر جعلی',
        'user_id' => $victim->id,
        'like_count' => 999,
        'reply_count' => 999,
    ])->assertOk();

    $comment = Comment::firstOrFail();

    expect($comment->user_id)->toBe($me->id)
        ->and($comment->like_count)->toBe(0)
        ->and($comment->reply_count)->toBe(0);
});

test('a top-level comment must say which page it belongs to', function (array $payload, array $expectedErrors) {
    actingAs(User::factory()->create())->postJson(route('comment.store'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($expectedErrors);

    expect(Comment::count())->toBe(0);
})->with([
    'no page and no object' => [['body' => 'نظر بدون صفحه'], ['object_page', 'object_id']],
    'page without object id' => [['body' => 'نظر', 'object_page' => 'recipe'], ['object_id']],
    'object id without page' => [['body' => 'نظر', 'object_id' => 1], ['object_page']],
    // صفحه‌ای که CommentService نمی‌شناسه، خطای اعتبارسنجی میده، نه ۵۰۰
    'unsupported page' => [['body' => 'نظر', 'object_page' => 'product', 'object_id' => 1], ['object_page']],
]);

test('loading more comments for an unsupported page is a validation error, not a server error', function () {
    getJson('/load-more-comments?' . http_build_query([
        'page' => 'product',
        'object_id' => 1,
        'offset' => 0,
    ]))->assertUnprocessable()->assertJsonValidationErrors(['object_page']);
});

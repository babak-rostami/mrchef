<?php

use App\Models\Comment;
use App\Models\CommentReaction;
use App\Models\User;

use function Pest\Laravel\delete;
use function Pest\Laravel\put;

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->admin()->create());
});

test('an admin can edit both the plain text and the rich content of a top-level comment', function () {
    $comment = Comment::factory()->create(['body' => 'متن قدیمی']);

    put(route('admin.comments.update', $comment->id), [
        'body' => 'متن اصلاح‌شده',
        'content' => '<p>نسخه‌ی ویرایش‌شده</p>',
    ])
        ->assertRedirect(route('admin.comments.index'))
        ->assertSessionHas('success');

    $fresh = $comment->fresh();

    expect($fresh->body)->toBe('متن اصلاح‌شده')
        ->and($fresh->content)->toBe('<p>نسخه‌ی ویرایش‌شده</p>');
});

test('emptying the rich content makes the comment fall back to its plain body', function () {
    $comment = Comment::factory()->create(['content' => '<p>نسخه‌ی ویرایش‌شده</p>']);

    put(route('admin.comments.update', $comment->id), [
        'body' => $comment->body,
        'content' => '',
    ])->assertSessionHas('success');

    expect($comment->fresh()->content)->toBeNull();
});

test('replies never get rich content, even if the request tries to send it', function () {
    $top = Comment::factory()->create();
    $reply = Comment::factory()->replyTo($top)->create();

    put(route('admin.comments.update', $reply->id), [
        'body' => 'پاسخ اصلاح‌شده',
        'content' => '<p>تلاش برای ادیتور روی پاسخ</p>',
    ])->assertSessionHas('success');

    $fresh = $reply->fresh();

    expect($fresh->body)->toBe('پاسخ اصلاح‌شده')
        ->and($fresh->content)->toBeNull();
});

test('a comment body can not be emptied', function () {
    $comment = Comment::factory()->create(['body' => 'متن اصلی']);

    put(route('admin.comments.update', $comment->id), ['body' => ''])
        ->assertSessionHasErrors('body');

    expect($comment->fresh()->body)->toBe('متن اصلی');
});

test('deleting a top-level comment also removes its replies and reactions', function () {
    // همون چیزی که مودال حذف به ادمین قول میده: «پاسخ‌هاش هم حذف میشن»
    $top = Comment::factory()->create(['reply_count' => 2]);
    Comment::factory()->count(2)->replyTo($top)->create();
    CommentReaction::create([
        'comment_id' => $top->id,
        'visitor_id' => str_repeat('a', 32),
        'reaction' => 'like',
    ]);

    delete(route('admin.comments.destroy', $top->id))->assertSessionHas('success');

    expect(Comment::count())->toBe(0)
        ->and(CommentReaction::count())->toBe(0);
});

test('deleting a reply decrements the reply counter of its parent', function () {
    $top = Comment::factory()->create(['reply_count' => 2]);
    $reply = Comment::factory()->replyTo($top)->create();
    Comment::factory()->replyTo($top)->create();

    delete(route('admin.comments.destroy', $reply->id))->assertSessionHas('success');

    expect($top->fresh()->reply_count)->toBe(1);
});

test('the reply counter stays accurate when deleting a reply also removes the replies made to it', function () {
    // حذف یک پاسخ، با cascade دیتابیس (ستون reply_id) پاسخ‌هایی که بهش جواب دادن رو هم می‌بره
    $top = Comment::factory()->create(['reply_count' => 3]);
    $answered = Comment::factory()->replyTo($top)->create();
    Comment::factory()->replyTo($top)->create(['reply_id' => $answered->id]);
    $unrelated = Comment::factory()->replyTo($top)->create();

    delete(route('admin.comments.destroy', $answered->id))->assertSessionHas('success');

    expect(Comment::where('parent_id', $top->id)->pluck('id')->all())->toBe([$unrelated->id])
        ->and($top->fresh()->reply_count)->toBe(1);
});

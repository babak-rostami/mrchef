<?php

use App\Models\Comment;
use App\Models\CommentReaction;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\postJson;

/**
 * یه «بازدیدکننده‌ی مهمان» با شناسه‌ی ثابت. کنترلر شناسه رو از
 * session('visitor_id') برمی‌داره، پس با withSession می‌تونیم چند آدم
 * مختلف رو شبیه‌سازی کنیم (بدون وابستگی به کوکی‌های تست).
 */
function reactAsVisitor($test, Comment $comment, string $visitorLetter, string $reaction)
{
    return $test->withSession(['visitor_id' => str_repeat($visitorLetter, 32)])
        ->postJson("/comments/{$comment->id}/reaction", ['reaction' => $reaction]);
}

test('the first like is recorded, counted and does not need a login', function () {
    $comment = Comment::factory()->create();

    reactAsVisitor($this, $comment, 'a', 'like')
        ->assertOk()
        ->assertExactJson(['like_count' => 1, 'dislike_count' => 0]);

    assertDatabaseHas('comment_reactions', [
        'comment_id' => $comment->id,
        'visitor_id' => str_repeat('a', 32),
        'reaction' => 'like',
    ]);
});

test('clicking the same reaction again removes it', function () {
    $comment = Comment::factory()->create();

    reactAsVisitor($this, $comment, 'a', 'like');
    reactAsVisitor($this, $comment, 'a', 'like')
        ->assertOk()
        ->assertExactJson(['like_count' => 0, 'dislike_count' => 0]);

    assertDatabaseMissing('comment_reactions', [
        'comment_id' => $comment->id,
        'visitor_id' => str_repeat('a', 32),
    ]);
});

test('switching from like to dislike moves the vote instead of adding a second one', function () {
    $comment = Comment::factory()->create();

    reactAsVisitor($this, $comment, 'a', 'like');
    reactAsVisitor($this, $comment, 'a', 'dislike')
        ->assertOk()
        ->assertExactJson(['like_count' => 0, 'dislike_count' => 1]);

    expect(CommentReaction::where('comment_id', $comment->id)->count())->toBe(1);
    assertDatabaseHas('comment_reactions', ['visitor_id' => str_repeat('a', 32), 'reaction' => 'dislike']);
});

test('different visitors are counted independently', function () {
    $comment = Comment::factory()->create();

    reactAsVisitor($this, $comment, 'a', 'like');
    reactAsVisitor($this, $comment, 'b', 'like')
        ->assertExactJson(['like_count' => 2, 'dislike_count' => 0]);

    // برداشتن لایکِ a به لایکِ b دست نمی‌زنه
    reactAsVisitor($this, $comment, 'a', 'like')
        ->assertExactJson(['like_count' => 1, 'dislike_count' => 0]);
});

test('a logged-in user is tracked by account, not by session', function () {
    $comment = Comment::factory()->create();
    $user = User::factory()->create();

    actingAs($user)->postJson("/comments/{$comment->id}/reaction", ['reaction' => 'like'])->assertOk();

    assertDatabaseHas('comment_reactions', [
        'comment_id' => $comment->id,
        'visitor_id' => 'u' . $user->id,
        'reaction' => 'like',
    ]);
});

test('the stored counters always equal the real number of reaction rows, whatever the click sequence', function () {
    // مهم‌ترین ریسک این کنترلر: ناهماهنگی شمارنده‌ها با ردیف‌های comment_reactions
    // بعد از ترکیب‌های مختلف toggle / switch
    $comment = Comment::factory()->create();

    $operations = [
        ['a', 'like'], ['b', 'like'], ['a', 'dislike'], ['c', 'dislike'], ['b', 'like'],
        ['a', 'dislike'], ['c', 'like'], ['b', 'dislike'], ['a', 'like'],
    ];

    foreach ($operations as [$visitor, $reaction]) {
        reactAsVisitor($this, $comment, $visitor, $reaction)->assertOk();

        $fresh = $comment->fresh();

        expect($fresh->like_count)->toBe(
            CommentReaction::where(['comment_id' => $comment->id, 'reaction' => 'like'])->count()
        );
        expect($fresh->dislike_count)->toBe(
            CommentReaction::where(['comment_id' => $comment->id, 'reaction' => 'dislike'])->count()
        );
    }
});

test('an invalid reaction type is rejected and changes nothing', function (?string $reaction) {
    $comment = Comment::factory()->create();

    reactAsVisitor($this, $comment, 'a', (string) $reaction)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('reaction');

    expect(CommentReaction::count())->toBe(0)
        ->and($comment->fresh()->like_count)->toBe(0)
        ->and($comment->fresh()->dislike_count)->toBe(0);
})->with([
    'unknown value' => ['love'],
    'empty' => [''],
]);

test('reacting to a comment that does not exist is a 404', function () {
    postJson('/comments/999999/reaction', ['reaction' => 'like'])->assertNotFound();
});

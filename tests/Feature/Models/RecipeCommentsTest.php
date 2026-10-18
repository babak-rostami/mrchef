<?php

use App\Models\Comment;
use App\Models\CommentReaction;
use App\Models\Recipe;

test('deleting a recipe removes its comments, replies and reactions but not other recipes\' comments', function () {
    // کامنت‌ها با رابطه‌ی polymorphic به رسپی وصلن و FK ندارن؛ RecipeObserver باید
    // موقع حذف رسپی پاکشون کنه، وگرنه کامنت‌های یتیم توی پنل ادمین می‌مونن
    $recipe = Recipe::factory()->create();
    $otherRecipe = Recipe::factory()->create();

    $top = Comment::factory()->onRecipe($recipe)->create(['reply_count' => 1]);
    Comment::factory()->replyTo($top)->create();
    CommentReaction::create([
        'comment_id' => $top->id,
        'visitor_id' => str_repeat('a', 32),
        'reaction' => 'like',
    ]);

    $kept = Comment::factory()->onRecipe($otherRecipe)->create();

    $recipe->delete();

    expect(Comment::pluck('id')->all())->toBe([$kept->id])
        ->and(CommentReaction::count())->toBe(0);
});

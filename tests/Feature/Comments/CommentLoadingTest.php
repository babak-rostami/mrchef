<?php

use App\Models\Comment;
use App\Models\Recipe;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

// صفحه‌ی رسپی از layout کامل (با @vite) استفاده می‌کنه؛ مستقل از build بودن assets
beforeEach(fn() => $this->withoutVite());

// ------------------------------------------------------------------
// showReplies
// ------------------------------------------------------------------

test('showReplies returns only that comment\'s replies, oldest first, and needs no login', function () {
    $recipe = Recipe::factory()->published()->create();
    $top = Comment::factory()->onRecipe($recipe)->create();
    $otherTop = Comment::factory()->onRecipe($recipe)->create();

    Comment::factory()->replyTo($top)->create(['body' => 'reply-newest', 'created_at' => now()]);
    Comment::factory()->replyTo($top)->create(['body' => 'reply-oldest', 'created_at' => now()->subHour()]);
    Comment::factory()->replyTo($otherTop)->create(['body' => 'reply-of-someone-else']);

    $html = getJson("/show-comment-replies/{$top->id}")->assertOk()->json('html');

    expect($html)
        ->toContain('reply-oldest')
        ->toContain('reply-newest')
        ->not->toContain('reply-of-someone-else');

    // پاسخ‌ها برخلاف کامنت‌های اصلی از قدیم به جدیدن (تفاوت عمدی طراحی)
    expect(strpos($html, 'reply-oldest'))->toBeLessThan(strpos($html, 'reply-newest'));
});

test('showReplies for a comment without replies returns an empty html', function () {
    $comment = Comment::factory()->create();

    getJson("/show-comment-replies/{$comment->id}")->assertOk()->assertExactJson(['html' => '']);
});

test('showReplies for a missing comment is a 404', function () {
    getJson('/show-comment-replies/999999')->assertNotFound();
});

// ------------------------------------------------------------------
// loadMore + CommentService::getTopLevelComments
// ------------------------------------------------------------------

test('loadMore pages newest-first through top-level comments and reports has_more', function () {
    $recipe = Recipe::factory()->published()->create();
    $perPage = Comment::PER_PAGE;
    $total = $perPage + 5;

    foreach (range(1, $total) as $i) {
        Comment::factory()->onRecipe($recipe)->create([
            'body' => sprintf('c-%03d', $i),
            // c-025 جدیدترینه
            'created_at' => now()->subMinutes($total - $i),
        ]);
    }

    $url = fn(int $offset) => '/load-more-comments?' . http_build_query([
        'page' => 'recipe',
        'object_id' => $recipe->id,
        'offset' => $offset,
    ]);

    $firstPage = getJson($url(0))
        ->assertOk()
        ->assertJson(['count' => $perPage, 'has_more' => true])
        ->json('html');

    expect($firstPage)
        ->toContain(sprintf('c-%03d', $total))   // جدیدترین
        ->not->toContain('c-001');               // قدیمی‌ترین هنوز نیومده

    $secondPage = getJson($url($perPage))
        ->assertOk()
        ->assertJson(['count' => 5, 'has_more' => false])
        ->json('html');

    expect($secondPage)
        ->toContain('c-001')
        ->toContain('c-005')
        ->not->toContain(sprintf('c-%03d', $total));
});

test('loadMore never mixes in replies or comments of other recipes', function () {
    $recipe = Recipe::factory()->published()->create();
    $otherRecipe = Recipe::factory()->published()->create();

    $top = Comment::factory()->onRecipe($recipe)->create(['body' => 'mine-top-level']);
    Comment::factory()->replyTo($top)->create(['body' => 'a-reply-body']);
    Comment::factory()->onRecipe($otherRecipe)->create(['body' => 'belongs-to-other-recipe']);

    $html = getJson('/load-more-comments?' . http_build_query([
        'page' => 'recipe',
        'object_id' => $recipe->id,
        'offset' => 0,
    ]))->assertOk()->assertJson(['count' => 1, 'has_more' => false])->json('html');

    expect($html)
        ->toContain('mine-top-level')
        ->not->toContain('a-reply-body')
        ->not->toContain('belongs-to-other-recipe');
});

test('loadMore rejects incomplete or nonsensical parameters', function (array $query) {
    getJson('/load-more-comments?' . http_build_query($query))->assertUnprocessable();
})->with([
    'missing page' => [['object_id' => 1, 'offset' => 0]],
    'missing object id' => [['page' => 'recipe', 'offset' => 0]],
    'missing offset' => [['page' => 'recipe', 'object_id' => 1]],
    'negative offset' => [['page' => 'recipe', 'object_id' => 1, 'offset' => -1]],
    'non numeric object id' => [['page' => 'recipe', 'object_id' => 'abc', 'offset' => 0]],
]);

// ------------------------------------------------------------------
// صفحه‌ی رسپی: مرز «نمایش نظرات بیشتر» (خطای off-by-one رایج)
// ------------------------------------------------------------------

test('the recipe page offers "load more" only when comments exceed one page, with a matching offset', function () {
    $recipe = Recipe::factory()->published()->create();
    $perPage = Comment::PER_PAGE;

    Comment::factory()->count($perPage)->onRecipe($recipe)->create();

    // دقیقاً یه صفحه: دکمه نباید باشه
    get(route('recipes.show', $recipe->slug))
        ->assertOk()
        ->assertDontSee('load-more-comments-btn', false)
        ->assertSee("data-offset=\"{$perPage}\"", false);

    // یکی بیشتر: دکمه باید بیاد، و offset همون تعداد نمایش‌داده‌شده‌ست
    // (JS با همین عدد کامنت‌های بعدی رو می‌گیره؛ ناهماهنگی یعنی تکرار یا گم شدن کامنت)
    Comment::factory()->onRecipe($recipe)->create();

    get(route('recipes.show', $recipe->slug))
        ->assertOk()
        ->assertSee('load-more-comments-btn', false)
        ->assertSee("data-offset=\"{$perPage}\"", false);
});

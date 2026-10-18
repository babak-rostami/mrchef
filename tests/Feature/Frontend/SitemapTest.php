<?php

use App\Models\Category;
use App\Models\Recipe;

use function Pest\Laravel\get;

test('the recipe sitemap lists published recipes only and is served as xml', function () {
    $published = Recipe::factory()->published()->create();
    $draft = Recipe::factory()->draft()->create();

    $response = get(route('sitemap.recipes', 1))->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('application/xml');

    $response
        ->assertSee(route('recipes.show', $published->slug), false)
        ->assertDontSee(route('recipes.show', $draft->slug), false);
});

test('a recipe always lives in the sitemap file derived from its id, and the index lists every file', function () {
    // شماره‌ی فایل فقط به id وابسته‌ست (نگاه کن به توضیح Recipe::SITEMAP_CHUNK_SIZE)؛
    // مرز ۱۰۰۰/۱۰۰۱ دقیقاً جاییه که اگه محاسبه off-by-one داشته باشه، لو میره
    $size = Recipe::SITEMAP_CHUNK_SIZE;

    $lastInFirstChunk = Recipe::factory()->published()->create(['id' => $size]);
    $firstInSecondChunk = Recipe::factory()->published()->create(['id' => $size + 1]);

    get(route('sitemap.recipes', 1))
        ->assertSee(route('recipes.show', $lastInFirstChunk->slug), false)
        ->assertDontSee(route('recipes.show', $firstInSecondChunk->slug), false);

    get(route('sitemap.recipes', 2))
        ->assertSee(route('recipes.show', $firstInSecondChunk->slug), false)
        ->assertDontSee(route('recipes.show', $lastInFirstChunk->slug), false);

    get(route('sitemap.index'))
        ->assertOk()
        ->assertSee(route('sitemap.pages'), false)
        ->assertSee(route('sitemap.recipes', 1), false)
        ->assertSee(route('sitemap.recipes', 2), false);
});

test('publishing, editing or deleting a recipe is reflected even though sitemap files are cached', function () {
    $recipe = Recipe::factory()->draft()->create();
    $url = route('recipes.show', $recipe->slug);

    // این درخواست فایل رو کش می‌کنه
    get(route('sitemap.recipes', 1))->assertDontSee($url, false);

    $recipe->update(['status' => Recipe::STATUS_PUBLISHED]);
    get(route('sitemap.recipes', 1))->assertSee($url, false);

    $recipe->delete();
    get(route('sitemap.recipes', 1))->assertDontSee($url, false);
});

test('the pages sitemap lists the static pages and every category', function () {
    Category::factory()->create(['slug' => 'soups']);

    get(route('sitemap.pages'))
        ->assertOk()
        ->assertSee(route('about'), false)
        ->assertSee(route('contact.show'), false)
        ->assertSee(route('recipes.index', 'soups'), false);
});

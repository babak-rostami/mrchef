<?php

use App\Models\Category;
use App\Models\Comment;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Unit;
use App\Models\User;

use function Pest\Laravel\get;

/*
| AdminRouteAccessTest فقط صفحه‌های index رو رندر می‌کنه. فرم‌های create/edit
| کلی کامپوننت Blade (x-form.*) و متغیر از کنترلر لازم دارن؛ اگه یکی از
| این‌ها خراب بشه (پراپ جاافتاده، متغیر حذف‌شده) فقط با باز کردن همون
| صفحه توی مرورگر متوجه میشی.
*/

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->admin()->create());
});

test('every admin create form renders', function () {
    foreach (['admin.category.create', 'admin.recipes.create', 'admin.ingredient.create', 'admin.unit.create'] as $name) {
        $response = $this->get(route($name));

        $this->assertSame(200, $response->status(), "{$name} باید رندر میشد ولی status = {$response->status()} برگشت.");
    }
});

test('every admin edit form renders', function () {
    $pages = [
        'category edit' => route('admin.category.edit', Category::factory()->create()->slug),
        'recipe edit' => route('admin.recipes.edit', Recipe::factory()->published()->create()->slug),
        'ingredient edit' => route('admin.ingredient.edit', Ingredient::factory()->create()->slug),
        'unit edit' => route('admin.unit.edit', Unit::factory()->create()->id),
        'comment edit' => route('admin.comments.edit', Comment::factory()->create()->id),
    ];

    foreach ($pages as $label => $url) {
        $response = $this->get($url);

        $this->assertSame(200, $response->status(), "{$label} باید رندر میشد ولی status = {$response->status()} برگشت.");
    }
});

test('the comment edit page offers the rich editor for comments but never for replies', function () {
    $top = Comment::factory()->create();
    $reply = Comment::factory()->replyTo($top)->create();

    get(route('admin.comments.edit', $top->id))->assertOk()->assertSee('id="content"', false);

    // پاسخ‌ها طبق تصمیم پروژه فقط body ساده دارن
    get(route('admin.comments.edit', $reply->id))->assertOk()->assertDontSee('id="content"', false);
});

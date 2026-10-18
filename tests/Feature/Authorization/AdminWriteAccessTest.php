<?php

use App\Models\Comment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| چرا این تست؟
|--------------------------------------------------------------------------
| AdminRouteAccessTest فقط GET روی چند صفحه‌ی index رو می‌بینه. این‌جا «همه‌ی»
| روت‌های admin_page رو از جدول واقعی روت‌ها (نه یه لیست دستی) با متد واقعی‌شون
| صدا می‌زنیم؛ پس اگه یه روزی یه روت POST/PUT/DELETE جدید بیرون از گروه
| role:admin تعریف بشه یا میدل‌ور از گروه برداشته بشه، این تست قرمز میشه.
| علاوه بر ریدایرکت، مطمئن میشیم هیچ جدولی هم تغییر نکرده.
*/

function adminPageRequests(int $commentId): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn($route) => str_starts_with($route->uri(), 'admin_page/'))
        ->map(fn($route) => [
            'method' => collect($route->methods())->first(fn($method) => $method !== 'HEAD'),
            // {comment} با route-model-binding به یه رکورد واقعی میبنده؛ بقیه‌ی پارامترها آزادن
            'uri' => '/' . preg_replace_callback(
                '/\{(\w+)\??\}/',
                fn($m) => (string) ($m[1] === 'comment' ? $commentId : 1),
                $route->uri()
            ),
        ])
        ->values()
        ->all();
}

function adminAreaRowCounts(): array
{
    return collect([
        'users', 'categories', 'recipes', 'ingredients', 'units', 'ingredient_units',
        'recipe_ingredients', 'comments', 'comment_reactions', 'contacts', 'ckeditor_images',
    ])->mapWithKeys(fn($table) => [$table => DB::table($table)->count()])->all();
}

function assertAdminAreaIsClosed($test, array $requests): void
{
    foreach ($requests as ['method' => $method, 'uri' => $uri]) {
        $response = $test->call($method, $uri);

        $test->assertTrue(
            $response->isRedirect(route('home')),
            "{$method} {$uri} باید به خانه ریدایرکت میشد ولی status = {$response->status()} برگشت."
        );
        $response->assertSessionHas('error');
    }
}

test('guests are turned away from every admin_page route and nothing is written', function () {
    $comment = Comment::factory()->create();
    $before = adminAreaRowCounts();

    $requests = adminPageRequests($comment->id);
    // اگه این عدد خیلی کم شد یعنی فیلتر روت‌ها خراب شده و تست دارد الکی سبز میشه
    expect(count($requests))->toBeGreaterThan(30);

    assertAdminAreaIsClosed($this, $requests);

    expect(adminAreaRowCounts())->toBe($before);
});

test('a logged-in regular user is turned away from every admin_page route and nothing is written', function () {
    $comment = Comment::factory()->create();
    actingAs(User::factory()->create());
    $before = adminAreaRowCounts();

    $requests = adminPageRequests($comment->id);
    expect(count($requests))->toBeGreaterThan(30);

    assertAdminAreaIsClosed($this, $requests);

    expect(adminAreaRowCounts())->toBe($before);
});

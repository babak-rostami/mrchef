<?php

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\Unit;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(fn() => $this->withoutVite());

// ------------------------------------------------------------------
// خانه
// ------------------------------------------------------------------

test('home features the newest published recipe once and hides drafts', function () {
    $oldest = Recipe::factory()->published()->create(['created_at' => now()->subDays(3)]);
    $middle = Recipe::factory()->published()->create(['created_at' => now()->subDays(2)]);
    $newest = Recipe::factory()->published()->create(['created_at' => now()->subDay()]);
    Recipe::factory()->draft()->create(['created_at' => now()]); // جدیدترین، ولی پیش‌نویس

    get('/')
        ->assertOk()
        ->assertViewHas('sigleRecipe', fn($recipe) => $recipe->is($newest))
        // رسپی بزرگ‌شده توی اسلایدر تکرار نمیشه و پیش‌نویس‌ها هیچ‌جا نیستن
        ->assertViewHas('recipes', fn($recipes) => $recipes->pluck('id')->values()->all() === [$middle->id, $oldest->id]);
});

test('home renders on a brand new site with no recipes at all', function () {
    get('/')->assertOk()->assertViewHas('sigleRecipe');
});

// ------------------------------------------------------------------
// لیست رسپی‌ها
// ------------------------------------------------------------------

test('the recipe list shows published recipes only and can be narrowed by category', function () {
    $cakes = Category::factory()->create(['slug' => 'cakes', 'name' => 'کیک‌ها']);
    $soups = Category::factory()->create(['slug' => 'soups', 'name' => 'سوپ‌ها']);

    $cake = Recipe::factory()->published()->create(['category_id' => $cakes->id]);
    $soup = Recipe::factory()->published()->create(['category_id' => $soups->id]);
    Recipe::factory()->draft()->create(['category_id' => $cakes->id]);

    get(route('recipes.index'))
        ->assertOk()
        ->assertViewHas('recipes', fn($r) => $r->pluck('id')->sort()->values()->all() === [$cake->id, $soup->id]);

    get(route('recipes.index', $cakes->slug))
        ->assertOk()
        ->assertViewHas('category', fn($category) => $category->is($cakes))
        ->assertViewHas('recipes', fn($r) => $r->pluck('id')->all() === [$cake->id])
        // دسته‌ی فعلی توی لیست «دسته‌های دیگه» تکرار نمیشه
        ->assertViewHas('categories', fn($c) => ! $c->contains('id', $cakes->id));
});

test('the recipe list exposes an ItemList schema only when there are recipes', function () {
    get(route('recipes.index'))->assertOk()->assertDontSee('"@type":"ItemList"', false);

    Recipe::factory()->published()->create();

    get(route('recipes.index'))->assertOk()->assertSee('"@type":"ItemList"', false);
});

// ------------------------------------------------------------------
// صفحه‌ی رسپی
// ------------------------------------------------------------------

test('a recipe page shows its ingredients with units and a matching Recipe schema', function () {
    $recipe = Recipe::factory()->published()->create([
        'title' => 'کیک شکلاتی خانگی ساده',
        'time_prepare' => 20,
        'time_cook' => 45,
        'servings' => 4,
    ]);
    RecipeIngredient::create([
        'recipe_id' => $recipe->id,
        'ingredient_id' => Ingredient::factory()->create(['name' => 'آرد'])->id,
        'unit_id' => Unit::factory()->create(['name' => 'پیمانه'])->id,
        'amount' => 3,
    ]);

    get(route('recipes.show', $recipe->slug))
        ->assertOk()
        ->assertSee('کیک شکلاتی خانگی ساده')
        ->assertSee('آرد')
        ->assertSee('پیمانه')
        ->assertSee('"@type":"Recipe"', false)
        ->assertSee('3 پیمانه آرد', false)   // recipeIngredient داخل JSON-LD
        ->assertSee('PT65M', false);          // totalTime = آماده‌سازی + پخت
});

test('a recipe that does not exist is a 404', function () {
    get('/recipe/no-such-recipe')->assertNotFound();
});

test('a recipe page still renders when its category was deleted', function () {
    // category_id با حذف دسته‌بندی null میشه؛ breadcrumb نباید کل صفحه رو بترکونه
    $recipe = Recipe::factory()->published()->create(['category_id' => null]);

    get(route('recipes.show', $recipe->slug))
        ->assertOk()
        ->assertSee($recipe->title);
});

test('an unpublished recipe is a 404 for the public but stays previewable for admins', function () {
    $draft = Recipe::factory()->draft()->create();
    $pending = Recipe::factory()->create(['status' => Recipe::STATUS_PENDING]);

    // مهمان
    get(route('recipes.show', $draft->slug))->assertNotFound();
    get(route('recipes.show', $pending->slug))->assertNotFound();

    // کاربر عادی لاگین‌شده
    actingAs(User::factory()->create());
    get(route('recipes.show', $draft->slug))->assertNotFound();

    // ادمین: لینک «مشاهده» توی لیست مدیریت رسپی‌ها همین صفحه رو برای پیش‌نمایش باز می‌کنه
    actingAs(User::factory()->admin()->create());
    get(route('recipes.show', $draft->slug))->assertOk();
    get(route('recipes.show', $pending->slug))->assertOk();
});

// ------------------------------------------------------------------
// درباره ما
// ------------------------------------------------------------------

test('the about page counts only published recipes and all categories', function () {
    Recipe::factory()->published()->count(2)->create();
    Recipe::factory()->draft()->create();

    get(route('about'))
        ->assertOk()
        ->assertViewHas('recipesCount', 2)
        ->assertViewHas('categoriesCount', Category::count());
});

// ------------------------------------------------------------------
// سئو و کش
// ------------------------------------------------------------------

test('public pages are indexable while the admin panel is noindex', function () {
    get('/')->assertSee('<meta name="robots" content="index, follow">', false);

    actingAs(User::factory()->admin()->create())
        ->get(route('admin.dashboard'))
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});

test('a newly created category shows up on the public site immediately, not after the cache expires', function () {
    Category::factory()->create(['name' => 'کیک‌ها']);
    get(route('recipes.index'))->assertSee('کیک‌ها');

    // لیست دسته‌ها یک ساعت کش میشه؛ CategoryObserver باید کش رو پاک کنه
    Category::factory()->create(['name' => 'سوپ‌ها']);
    get(route('recipes.index'))->assertSee('سوپ‌ها');
});

<?php

use App\Models\Category;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\Ingredient;
use App\Models\Unit;
use App\Models\User;
use App\Services\ImageUploadService;
use Illuminate\Http\UploadedFile;

use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

/*
| آپلودر تصویر (FTP + GD) رو فقط توی جاهایی که کنترلر مستقیم صداش می‌زنه mock
| می‌کنیم؛ خودِ ImageUploadService توی Services/ImageUploadServiceTest با
| دیسک fake و GD واقعی تست میشه.
*/

beforeEach(function () {
    $this->withoutVite();
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

function validRecipePayload(Category $category, array $overrides = []): array
{
    return array_merge([
        'category_id' => $category->id,
        'title' => 'طرز تهیه کیک شکلاتی خانگی',
        'slug' => 'homemade-chocolate-cake',
        'description' => 'یک کیک شکلاتی خوشمزه و ساده برای مهمانی‌های خانوادگی',
        'body' => '<p>مواد را مخلوط کنید و بپزید.</p>',
        'status' => 1,
        'time_prepare' => 20,
        'time_cook' => 45,
        'servings' => 4,
        'image' => UploadedFile::fake()->image('cover.jpg', 600, 600),
    ], $overrides);
}

function validRecipeUpdatePayload(Category $category, array $overrides = []): array
{
    return array_merge([
        'category_id' => $category->id,
        'title' => 'عنوان جدید برای رسپی من',
        'description' => 'توضیح جدید و کامل‌تر درباره‌ی این رسپی',
        'body' => '<p>طرز پخت جدید</p>',
        'status' => 1,
    ], $overrides);
}

// ------------------------------------------------------------------
// لیست
// ------------------------------------------------------------------

test('the admin recipe list shows the real publication status of each recipe', function () {
    // ستون وضعیت قبلاً به $row->is_read (که روی رسپی وجود نداره) وصل بود و
    // برای همه‌ی رسپی‌ها «جدید» نشون می‌داد
    Recipe::factory()->published()->create();
    Recipe::factory()->draft()->create();

    get(route('admin.recipes.index'))
        ->assertOk()
        ->assertSee('تایید شده')
        ->assertSee('تایید نشده');
});

// ------------------------------------------------------------------
// store
// ------------------------------------------------------------------

test('an admin can create a recipe: author, slug and uploaded image path are stored', function () {
    $this->mock(ImageUploadService::class, function ($mock) {
        $mock->shouldReceive('upload')->once()
            ->withArgs(fn($file, $directory, $options) => $file instanceof UploadedFile
                && $directory === Recipe::IMAGE_DIRECTORY
                && ! empty($options['filename']))
            ->andReturn('recipe/images/2026/07/cake.webp');
    });

    $category = Category::factory()->create();

    post(route('admin.recipes.store'), validRecipePayload($category))
        ->assertRedirect(route('admin.recipes.index'))
        ->assertSessionHas('success');

    $recipe = Recipe::where('slug', 'homemade-chocolate-cake')->firstOrFail();

    expect($recipe->user_id)->toBe($this->admin->id)
        ->and($recipe->category_id)->toBe($category->id)
        ->and($recipe->image)->toBe('recipe/images/2026/07/cake.webp')
        ->and($recipe->status)->toBe(1)
        ->and($recipe->title)->toBe('طرز تهیه کیک شکلاتی خانگی');
});

test('a recipe can not reuse an existing slug', function () {
    $category = Category::factory()->create();
    Recipe::factory()->create(['slug' => 'homemade-chocolate-cake']);

    post(route('admin.recipes.store'), validRecipePayload($category))
        ->assertSessionHasErrors('slug');

    expect(Recipe::count())->toBe(1);
});

test('invalid recipes are rejected and nothing is stored', function (string $field, mixed $value) {
    $category = Category::factory()->create();

    post(route('admin.recipes.store'), validRecipePayload($category, [$field => $value]))
        ->assertSessionHasErrors($field);

    expect(Recipe::count())->toBe(0);
})->with([
    'title too short' => ['title', 'کوتاه'],
    'title too long' => ['title', str_repeat('ا', 56)],
    'slug too short' => ['slug', 'short-slug'],
    'slug too long' => ['slug', str_repeat('a', 56)],
    'description too short' => ['description', 'خیلی کوتاه'],
    'body missing' => ['body', ''],
    'unknown category' => ['category_id', 999999],
    'non numeric prepare time' => ['time_prepare', 'abc'],
]);

test('a recipe needs a real image', function () {
    $category = Category::factory()->create();

    $withoutImage = validRecipePayload($category);
    unset($withoutImage['image']);

    post(route('admin.recipes.store'), $withoutImage)->assertSessionHasErrors('image');

    post(route('admin.recipes.store'), validRecipePayload($category, [
        'image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
    ]))->assertSessionHasErrors('image');

    expect(Recipe::count())->toBe(0);
});

// ------------------------------------------------------------------
// update
// ------------------------------------------------------------------

test('updating a recipe changes its content but never its slug, even if one is sent', function () {
    $recipe = Recipe::factory()->published()->create(['slug' => 'original-recipe-slug-1']);

    put(
        route('admin.recipes.update', $recipe->slug),
        validRecipeUpdatePayload($recipe->category, ['slug' => 'hacked-slug-value-123', 'status' => 0])
    )
        ->assertRedirect(route('admin.recipes.index'))
        ->assertSessionHas('success');

    $fresh = $recipe->fresh();

    // اسلاگ = آدرس صفحه؛ تغییرش لینک‌های ایندکس‌شده‌ی گوگل رو می‌شکنه
    expect($fresh->slug)->toBe('original-recipe-slug-1')
        ->and($fresh->title)->toBe('عنوان جدید برای رسپی من')
        ->and($fresh->status)->toBe(0);
});

test('a new image replaces the old file in place instead of leaving it orphaned', function () {
    $this->mock(ImageUploadService::class, function ($mock) {
        $mock->shouldReceive('replace')->once()
            ->withArgs(fn($file, $oldPath, $directory) => $file instanceof UploadedFile
                && $oldPath === 'recipe/images/2026/07/old.webp'
                && $directory === Recipe::IMAGE_DIRECTORY)
            ->andReturn('recipe/images/2026/07/old.webp');
    });

    $recipe = Recipe::factory()->published()->create(['image' => 'recipe/images/2026/07/old.webp']);

    put(
        route('admin.recipes.update', $recipe->slug),
        validRecipeUpdatePayload($recipe->category, ['image' => UploadedFile::fake()->image('new.jpg')])
    )->assertSessionHas('success');

    expect($recipe->fresh()->image)->toBe('recipe/images/2026/07/old.webp');
});

test('updating a recipe that does not exist reports an error', function () {
    $category = Category::factory()->create();

    put(route('admin.recipes.update', 'no-such-recipe'), validRecipeUpdatePayload($category))
        ->assertSessionHas('error');
});

// ------------------------------------------------------------------
// destroy
// ------------------------------------------------------------------

test('deleting a recipe removes it together with its ingredient lines', function () {
    $recipe = Recipe::factory()->create();
    RecipeIngredient::create([
        'recipe_id' => $recipe->id,
        'ingredient_id' => Ingredient::factory()->create()->id,
        'unit_id' => Unit::factory()->create()->id,
        'amount' => 2,
    ]);

    delete(route('admin.recipes.destroy', $recipe->id))->assertSessionHas('success');

    expect(Recipe::find($recipe->id))->toBeNull()
        ->and(RecipeIngredient::count())->toBe(0);
});

test('deleting a recipe that does not exist reports an error and deletes nothing', function () {
    Recipe::factory()->create();

    delete(route('admin.recipes.destroy', 999999))->assertSessionHas('error');

    expect(Recipe::count())->toBe(1);
});

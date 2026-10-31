<?php

use App\Models\Category;
use App\Models\User;

use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->admin()->create());
});

function validCategoryPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'کیک‌ها',
        'name_en' => 'cakes',
        'title' => 'کیک‌ها',
        'slug' => 'cakes-and-desserts',
        'description' => 'دستور پخت انواع کیک و دسر خانگی',
    ], $overrides);
}

test('an admin can create a category under a parent without uploading an image', function () {
    $parent = Category::factory()->create();

    post(route('admin.category.store'), validCategoryPayload(['parent_id' => $parent->id]))
        ->assertRedirect(route('admin.category.index'))
        ->assertSessionHas('success');

    $category = Category::where('slug', 'cakes-and-desserts')->firstOrFail();

    expect($category->parent_id)->toBe($parent->id)
        ->and($category->name)->toBe('کیک‌ها');
});

test('a category can not reuse an existing slug', function () {
    Category::factory()->create(['slug' => 'cakes-and-desserts']);

    post(route('admin.category.store'), validCategoryPayload())->assertSessionHasErrors('slug');

    expect(Category::count())->toBe(1);
});

test('invalid categories are rejected and nothing is stored', function (string $field, mixed $value) {
    post(route('admin.category.store'), validCategoryPayload([$field => $value]))
        ->assertSessionHasErrors($field);

    expect(Category::count())->toBe(0);
})->with([
    'name too long' => ['name', str_repeat('ا', 41)],
    'english name missing' => ['name_en', ''],
    'description missing' => ['description', ''],
    'slug missing' => ['slug', ''],
    'slug too long' => ['slug', str_repeat('a', 41)],
    'parent does not exist' => ['parent_id', 999999],
]);

test('updating a category changes its content and leaves the slug alone when none is sent', function () {
    $category = Category::factory()->create(['slug' => 'old-category-slug']);
    $parent = Category::factory()->create();

    put(route('admin.category.update', $category->slug), [
        'name' => 'نام جدید',
        'name_en' => 'new name',
        'title' => 'نام جدید',
        'description' => 'توضیح جدید دسته‌بندی',
        'parent_id' => $parent->id,
    ])
        ->assertRedirect(route('admin.category.index'))
        ->assertSessionHas('success');

    $fresh = $category->fresh();

    expect($fresh->name)->toBe('نام جدید')
        ->and($fresh->parent_id)->toBe($parent->id)
        ->and($fresh->slug)->toBe('old-category-slug');
});

test('a category slug can not be changed through an update request', function () {
    // اسلاگ = آدرس صفحه‌ی دسته‌بندی؛ مثل رسپی و ماده اولیه بعد از ساخت ثابته
    $category = Category::factory()->create(['slug' => 'old-category-slug']);

    put(route('admin.category.update', $category->slug), [
        'name' => 'نام جدید',
        'name_en' => 'new name',
        'title' => 'نام جدید',
        'description' => 'توضیح جدید دسته‌بندی',
        'slug' => 'hacked-category-slug',
    ])->assertSessionHas('success');

    expect($category->fresh()->slug)->toBe('old-category-slug');
});

test('editing a category that does not exist redirects to the list with an error', function () {
    get(route('admin.category.edit', 'no-such-category'))
        ->assertRedirect(route('admin.category.index'))
        ->assertSessionHas('error');
});

test('updating a category that does not exist redirects to the list with an error', function () {
    put(route('admin.category.update', 'no-such-category'), [
        'name' => 'نام جدید',
        'name_en' => 'new name',
        'title' => 'نام جدید',
        'description' => 'توضیح جدید دسته‌بندی',
    ])
        ->assertRedirect(route('admin.category.index'))
        ->assertSessionHas('error');
});

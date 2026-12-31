<?php

use App\Enums\Shop\AttributeType;
use App\Models\Shop\Attribute;
use App\Models\Shop\AttributeValue;
use App\Models\Shop\Category;
use App\Models\Shop\ProductAttribute;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Shop;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->admin()->create());
});

function shopCategoryPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'روغن‌ها',
        'slug' => 'oils',
        'title' => 'خرید انواع روغن',
        'description' => 'روغن‌های طبیعی و اصل',
        'body' => '',
        'parent_id' => '',
        'status' => 1,
        'priority' => '2',
    ], $overrides);
}

// ───────────── دسته‌بندی‌ها ─────────────

test('the category pages render', function () {
    $parent = Category::factory()->create(['name' => 'مواد غذایی']);
    Category::factory()->create(['name' => 'برنج', 'parent_id' => $parent->id]);

    get(route('admin.shop.categories.index'))->assertOk()->assertSee('مواد غذایی')->assertSee('برنج');
    get(route('admin.shop.categories.create'))->assertOk()->assertSee('name="slug"', false);
    get(route('admin.shop.categories.edit', $parent->id))->assertOk()->assertSee('مواد غذایی');
});

test('editing a category that does not exist is a 404', function () {
    get(route('admin.shop.categories.edit', 999999))->assertNotFound();
});

test('an admin can create a category without an image', function () {
    post(route('admin.shop.categories.store'), shopCategoryPayload())
        ->assertRedirect(route('admin.shop.categories.index'))
        ->assertSessionHas('success');

    $category = Category::where('slug', 'oils')->firstOrFail();

    expect($category->name)->toBe('روغن‌ها')
        ->and($category->title)->toBe('خرید انواع روغن')
        ->and($category->parent_id)->toBeNull()
        ->and($category->priority)->toBe(2)
        ->and($category->image)->toBeNull();
});

test('a category image is uploaded when one is given', function () {
    if (! function_exists('imagewebp')) {
        $this->markTestSkipped('GD بدون پشتیبانی WebP؛ آپلود تصویر تست نمیشه.');
    }

    Storage::fake('ftp');

    post(route('admin.shop.categories.store'), shopCategoryPayload(['image' => UploadedFile::fake()->image('c.jpg', 600, 600)]))
        ->assertSessionHas('success');

    $category = Category::firstOrFail();

    expect($category->image)->not->toBeNull();
    Storage::disk('ftp')->assertExists($category->image);
});

test('a category can be put under a main category only', function () {
    $main = Category::factory()->create();
    $child = Category::factory()->create(['parent_id' => $main->id]);

    post(route('admin.shop.categories.store'), shopCategoryPayload(['parent_id' => $main->id]))->assertSessionHasNoErrors();
    expect(Category::where('slug', 'oils')->sole()->parent_id)->toBe($main->id);

    // والد باید خودش دسته‌ی اصلی باشه، نه زیردسته
    post(route('admin.shop.categories.store'), shopCategoryPayload(['slug' => 'deep', 'parent_id' => $child->id]))
        ->assertSessionHasErrors('parent_id');
    post(route('admin.shop.categories.store'), shopCategoryPayload(['slug' => 'ghost', 'parent_id' => 999999]))
        ->assertSessionHasErrors('parent_id');

    expect(Category::where('slug', 'deep')->exists())->toBeFalse();
});

test('invalid categories are rejected and nothing is stored', function (array $overrides, string $field) {
    post(route('admin.shop.categories.store'), shopCategoryPayload($overrides))->assertSessionHasErrors($field);

    expect(Category::count())->toBe(0);
})->with([
    'name missing' => [['name' => ''], 'name'],
    'title missing' => [['title' => ''], 'title'],
    'slug missing' => [['slug' => ''], 'slug'],
    'slug in persian' => [['slug' => 'روغن'], 'slug'],
    'slug with spaces' => [['slug' => 'my slug'], 'slug'],
    'description too long' => [['description' => str_repeat('ا', 321)], 'description'],
    'unknown status' => [['status' => 5], 'status'],
    'priority not a number' => [['priority' => 'abc'], 'priority'],
]);

test('a category slug can not be reused', function () {
    Category::factory()->create(['slug' => 'oils']);

    post(route('admin.shop.categories.store'), shopCategoryPayload())->assertSessionHasErrors('slug');

    expect(Category::count())->toBe(1);
});

test('updating a category changes its content but never its slug', function () {
    $category = Category::factory()->create(['slug' => 'oils', 'name' => 'قدیمی']);

    put(route('admin.shop.categories.update', $category->id), shopCategoryPayload(['name' => 'جدید', 'slug' => 'hacked', 'status' => 0]))
        ->assertRedirect(route('admin.shop.categories.index'))
        ->assertSessionHas('success');

    $fresh = $category->fresh();

    expect($fresh->name)->toBe('جدید')->and($fresh->status)->toBe(0)->and($fresh->slug)->toBe('oils');
});

test('a category can not be its own parent', function () {
    $category = Category::factory()->create();

    put(route('admin.shop.categories.update', $category->id), shopCategoryPayload(['parent_id' => $category->id]))
        ->assertSessionHasErrors('parent_id');

    expect($category->fresh()->parent_id)->toBeNull();
});

// ───────────── ویژگی‌ها ─────────────

test('the attribute pages render', function () {
    $attribute = Attribute::factory()->create(['name' => 'حجم']);
    AttributeValue::factory()->create(['attribute_id' => $attribute->id, 'value' => '500ml']);

    get(route('admin.shop.attributes.index'))->assertOk()->assertSee('حجم');
    get(route('admin.shop.attributes.edit', $attribute->id))->assertOk()->assertSee('500ml');
    get(route('admin.shop.attributes.edit', 999999))->assertNotFound();
});

test('an admin can create attributes of both types', function (string $type) {
    post(route('admin.shop.attributes.store'), ['name' => 'ویژگی تست', 'slug' => 'test-attr', 'type' => $type, 'sort_order' => '3'])
        ->assertSessionHas('success');

    $attribute = Attribute::where('slug', 'test-attr')->firstOrFail();

    expect($attribute->type->value)->toBe($type)->and($attribute->sort_order)->toBe(3);
})->with([AttributeType::Variant->value, AttributeType::Info->value]);

test('invalid attributes are rejected', function (array $overrides, string $field) {
    Attribute::factory()->create(['slug' => 'taken']);

    post(route('admin.shop.attributes.store'), array_merge(['name' => 'حجم', 'slug' => 'volume', 'type' => 'variant'], $overrides))
        ->assertSessionHasErrors($field);

    expect(Attribute::count())->toBe(1);
})->with([
    'name missing' => [['name' => ''], 'name'],
    'slug in persian' => [['slug' => 'حجم'], 'slug'],
    'slug already used' => [['slug' => 'taken'], 'slug'],
    'unknown type' => [['type' => 'weird'], 'type'],
    'type missing' => [['type' => ''], 'type'],
]);

test('updating an attribute never changes its type or slug', function () {
    $attribute = Attribute::factory()->create(['name' => 'حجم', 'slug' => 'volume', 'type' => AttributeType::Variant]);

    put(route('admin.shop.attributes.update', $attribute->id), ['name' => 'گنجایش', 'sort_order' => '7', 'type' => 'info', 'slug' => 'hacked'])
        ->assertSessionHas('success');

    $fresh = $attribute->fresh();

    expect($fresh->name)->toBe('گنجایش')
        ->and($fresh->sort_order)->toBe(7)
        ->and($fresh->type)->toBe(AttributeType::Variant)
        ->and($fresh->slug)->toBe('volume');
});

// ───────────── مقدارهای ویژگی ─────────────

test('values can be added and renamed, and are unique inside one attribute only', function () {
    $volume = Attribute::factory()->create();
    $size = Attribute::factory()->create();

    post(route('admin.shop.attributes.values.store', $volume->id), ['value' => '500ml', 'sort_order' => '1'])->assertSessionHas('success');
    expect($volume->values()->sole()->value)->toBe('500ml');

    // تکراری توی همون ویژگی رد میشه، ولی توی ویژگی دیگه مجازه
    post(route('admin.shop.attributes.values.store', $volume->id), ['value' => '500ml'])->assertSessionHasErrors('value');
    post(route('admin.shop.attributes.values.store', $size->id), ['value' => '500ml'])->assertSessionHasNoErrors();

    $value = $volume->values()->sole();

    // نام خودش رو می‌تونه نگه داره (ignore)، ولی نمی‌تونه با مقدار دیگه‌ی همین ویژگی یکی بشه
    $other = AttributeValue::factory()->create(['attribute_id' => $volume->id, 'value' => '1l']);

    put(route('admin.shop.attributes.values.update', [$volume->id, $value->id]), ['value' => '500ml', 'sort_order' => '4'])->assertSessionHasNoErrors();
    put(route('admin.shop.attributes.values.update', [$volume->id, $value->id]), ['value' => '1l'])->assertSessionHasErrors('value');
    put(route('admin.shop.attributes.values.update', [$volume->id, $value->id]), ['value' => '750ml'])->assertSessionHas('success');

    expect($value->fresh()->value)->toBe('750ml')->and($other->fresh()->value)->toBe('1l');
});

test('an empty value is rejected', function () {
    $attribute = Attribute::factory()->create();

    post(route('admin.shop.attributes.values.store', $attribute->id), ['value' => ''])->assertSessionHasErrors('value');

    expect($attribute->values()->count())->toBe(0);
});

test('an unused value can be deleted', function () {
    $value = AttributeValue::factory()->create();

    delete(route('admin.shop.attributes.values.destroy', [$value->attribute_id, $value->id]))->assertSessionHas('success');

    expect(AttributeValue::find($value->id))->toBeNull();
});

test('a value used by a variant or by a product info row can not be deleted', function () {
    [, $variants] = Shop::variantProduct(['500ml' => [250000, 5]]);
    $usedByVariant = $variants['500ml']->optionValues()->sole();

    $infoAttribute = Attribute::factory()->info()->create();
    $usedByInfo = AttributeValue::factory()->create(['attribute_id' => $infoAttribute->id]);
    ProductAttribute::create([
        'product_id' => Shop::product()->id,
        'attribute_id' => $infoAttribute->id,
        'attribute_value_id' => $usedByInfo->id,
    ]);

    foreach ([$usedByVariant, $usedByInfo] as $value) {
        delete(route('admin.shop.attributes.values.destroy', [$value->attribute_id, $value->id]))
            ->assertSessionHas('error', trans('shop.errors.attribute_value_in_use', [], 'fa'));

        expect(AttributeValue::find($value->id))->not->toBeNull();
    }
});

test('a value can only be touched through its own attribute', function () {
    $mine = Attribute::factory()->create();
    $value = AttributeValue::factory()->create();

    put(route('admin.shop.attributes.values.update', [$mine->id, $value->id]), ['value' => 'hijack'])->assertNotFound();
    delete(route('admin.shop.attributes.values.destroy', [$mine->id, $value->id]))->assertNotFound();

    expect(AttributeValue::find($value->id)->value)->not->toBe('hijack');
});

// ───────────── دسترسی ─────────────

test('a regular user can not use any category or attribute action', function () {
    actingAs(User::factory()->create());
    $attribute = Attribute::factory()->create();

    get(route('admin.shop.categories.index'))->assertRedirect(route('home'));
    post(route('admin.shop.categories.store'), shopCategoryPayload())->assertRedirect(route('home'));
    post(route('admin.shop.attributes.store'), ['name' => 'x', 'slug' => 'x-y', 'type' => 'variant'])->assertRedirect(route('home'));
    post(route('admin.shop.attributes.values.store', $attribute->id), ['value' => '1l'])->assertRedirect(route('home'));

    expect(Category::count())->toBe(0)->and(Attribute::count())->toBe(1)->and(AttributeValue::count())->toBe(0);
});

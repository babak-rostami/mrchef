<?php

use App\Models\Ingredient;
use App\Models\IngredientUnit;
use App\Models\Unit;
use App\Models\User;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->admin()->create());

    $this->ingredient = Ingredient::factory()->create();
    $this->unit = Unit::factory()->create(['name' => 'قاشق غذاخوری']);
});

test('an admin can define the weight of a unit for an ingredient', function () {
    post(route('admin.ingredient.units.store', $this->ingredient->slug), [
        'unit_id' => $this->unit->id,
        'unit_weight_in_gram' => 12,
    ])->assertSessionHas('success');

    assertDatabaseHas('ingredient_units', [
        'ingredient_id' => $this->ingredient->id,
        'unit_id' => $this->unit->id,
        'unit_weight_in_gram' => 12,
    ]);
});

test('the same unit can not be defined twice for one ingredient, and the first weight survives', function () {
    $url = route('admin.ingredient.units.store', $this->ingredient->slug);

    post($url, ['unit_id' => $this->unit->id, 'unit_weight_in_gram' => 12]);
    post($url, ['unit_id' => $this->unit->id, 'unit_weight_in_gram' => 99])->assertSessionHas('error');

    expect(IngredientUnit::count())->toBe(1)
        ->and(IngredientUnit::first()->unit_weight_in_gram)->toBe(12);
});

test('invalid unit weights are rejected and nothing is stored', function (array $payload) {
    post(route('admin.ingredient.units.store', $this->ingredient->slug), $payload)
        ->assertSessionHasErrors();

    expect(IngredientUnit::count())->toBe(0);
})->with([
    'zero weight' => [['unit_id' => 1, 'unit_weight_in_gram' => 0]],
    'missing weight' => [['unit_id' => 1]],
    'missing unit' => [['unit_weight_in_gram' => 12]],
    'unknown unit' => [['unit_id' => 999999, 'unit_weight_in_gram' => 12]],
]);

test('defining a unit for an ingredient slug that does not exist stores nothing', function () {
    post(route('admin.ingredient.units.store', 'no-such-ingredient'), [
        'unit_id' => $this->unit->id,
        'unit_weight_in_gram' => 12,
    ])->assertSessionHas('error');

    expect(IngredientUnit::count())->toBe(0);
});

test('updating a weight changes only that ingredient and unit pair', function () {
    $otherIngredient = Ingredient::factory()->create();
    IngredientUnit::create(['ingredient_id' => $this->ingredient->id, 'unit_id' => $this->unit->id, 'unit_weight_in_gram' => 12]);
    IngredientUnit::create(['ingredient_id' => $otherIngredient->id, 'unit_id' => $this->unit->id, 'unit_weight_in_gram' => 12]);

    // توجه: روت update/destroy برخلاف index/store، id (نه slug) ماده اولیه رو می‌گیره
    put(route('admin.ingredient.units.update', ['ingredient' => $this->ingredient->id, 'unit' => $this->unit->id]), [
        'unit_weight_in_gram' => 15,
    ])->assertSessionHas('success');

    expect(IngredientUnit::where('ingredient_id', $this->ingredient->id)->first()->unit_weight_in_gram)->toBe(15)
        ->and(IngredientUnit::where('ingredient_id', $otherIngredient->id)->first()->unit_weight_in_gram)->toBe(12);
});

test('updating a weight that was never defined reports an error', function () {
    put(route('admin.ingredient.units.update', ['ingredient' => $this->ingredient->id, 'unit' => $this->unit->id]), [
        'unit_weight_in_gram' => 15,
    ])->assertSessionHas('error');

    expect(IngredientUnit::count())->toBe(0);
});

test('the index page lists the units defined for the ingredient', function () {
    IngredientUnit::create(['ingredient_id' => $this->ingredient->id, 'unit_id' => $this->unit->id, 'unit_weight_in_gram' => 12]);

    get(route('admin.ingredient.units.index', $this->ingredient->slug))
        ->assertOk()
        ->assertSee('قاشق غذاخوری');
});

test('the index page for an unknown ingredient redirects back with an error', function () {
    get(route('admin.ingredient.units.index', 'no-such-ingredient'))
        ->assertRedirect()
        ->assertSessionHas('error');
});

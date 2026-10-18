<?php

use App\Models\Ingredient;
use App\Models\IngredientUnit;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\Unit;
use App\Models\User;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->admin()->create());

    $this->recipe = Recipe::factory()->published()->create();
    $this->ingredient = Ingredient::factory()->create(['name' => 'آرد']);
    $this->unit = Unit::factory()->create(['name' => 'پیمانه']);

    // واحدی که برای ماده تعریف نشده باشه رو سرور قبول نمیکنه
    IngredientUnit::create([
        'ingredient_id' => $this->ingredient->id,
        'unit_id' => $this->unit->id,
        'unit_weight_in_gram' => 120,
    ]);
});

test('an admin can add an ingredient with its amount and unit to a recipe', function () {
    // store با id رسپی کار می‌کنه (index با slug)
    post(route('admin.recipe.ingredients.store', $this->recipe->id), [
        'ingredient_id' => $this->ingredient->id,
        'unit_id' => $this->unit->id,
        'amount' => 2,
    ])->assertSessionHas('success');

    assertDatabaseHas('recipe_ingredients', [
        'recipe_id' => $this->recipe->id,
        'ingredient_id' => $this->ingredient->id,
        'unit_id' => $this->unit->id,
        'amount' => 2,
    ]);
});

test('a unit that is not defined for the ingredient is rejected', function () {
    $neverDefined = Unit::factory()->create();
    $definedForAnotherIngredient = Unit::factory()->create();
    IngredientUnit::create([
        'ingredient_id' => Ingredient::factory()->create()->id,
        'unit_id' => $definedForAnotherIngredient->id,
        'unit_weight_in_gram' => 10,
    ]);

    foreach ([$neverDefined, $definedForAnotherIngredient] as $unit) {
        post(route('admin.recipe.ingredients.store', $this->recipe->id), [
            'ingredient_id' => $this->ingredient->id,
            'unit_id' => $unit->id,
            'amount' => 2,
        ])->assertSessionHasErrors('unit_id');
    }

    expect(RecipeIngredient::count())->toBe(0);
});

test('the same ingredient can not be added twice to one recipe, even with another unit', function () {
    $otherUnit = Unit::factory()->create();
    IngredientUnit::create(['ingredient_id' => $this->ingredient->id, 'unit_id' => $otherUnit->id, 'unit_weight_in_gram' => 150]);
    $url = route('admin.recipe.ingredients.store', $this->recipe->id);

    post($url, ['ingredient_id' => $this->ingredient->id, 'unit_id' => $this->unit->id, 'amount' => 2]);
    post($url, ['ingredient_id' => $this->ingredient->id, 'unit_id' => $otherUnit->id, 'amount' => 9])
        ->assertSessionHas('error');

    expect(RecipeIngredient::count())->toBe(1)
        ->and(RecipeIngredient::first()->amount)->toBe(2);
});

test('the same ingredient can be used in different recipes', function () {
    $otherRecipe = Recipe::factory()->published()->create();
    $payload = ['ingredient_id' => $this->ingredient->id, 'unit_id' => $this->unit->id, 'amount' => 2];

    post(route('admin.recipe.ingredients.store', $this->recipe->id), $payload);
    post(route('admin.recipe.ingredients.store', $otherRecipe->id), $payload)->assertSessionHas('success');

    expect(RecipeIngredient::count())->toBe(2);
});

test('invalid ingredient lines are rejected and nothing is stored', function (array $overrides) {
    post(
        route('admin.recipe.ingredients.store', $this->recipe->id),
        array_merge(['ingredient_id' => $this->ingredient->id, 'unit_id' => $this->unit->id, 'amount' => 2], $overrides)
    )->assertSessionHasErrors();

    expect(RecipeIngredient::count())->toBe(0);
})->with([
    'zero amount' => [['amount' => 0]],
    'missing amount' => [['amount' => '']],
    'unknown ingredient' => [['ingredient_id' => 999999]],
    'unknown unit' => [['unit_id' => 999999]],
]);

test('adding an ingredient to a recipe that does not exist stores nothing', function () {
    post(route('admin.recipe.ingredients.store', 999999), [
        'ingredient_id' => $this->ingredient->id,
        'unit_id' => $this->unit->id,
        'amount' => 2,
    ])->assertSessionHas('error');

    expect(RecipeIngredient::count())->toBe(0);
});

test('updating an amount touches only that recipe, not other recipes using the same ingredient', function () {
    $otherRecipe = Recipe::factory()->published()->create();
    RecipeIngredient::create(['recipe_id' => $this->recipe->id, 'ingredient_id' => $this->ingredient->id, 'unit_id' => $this->unit->id, 'amount' => 2]);
    RecipeIngredient::create(['recipe_id' => $otherRecipe->id, 'ingredient_id' => $this->ingredient->id, 'unit_id' => $this->unit->id, 'amount' => 2]);

    put(route('admin.recipe.ingredients.update', ['recipe' => $this->recipe->id, 'ingredient' => $this->ingredient->id]), [
        'amount' => 5,
    ])->assertSessionHas('success');

    expect(RecipeIngredient::where('recipe_id', $this->recipe->id)->first()->amount)->toBe(5)
        ->and(RecipeIngredient::where('recipe_id', $otherRecipe->id)->first()->amount)->toBe(2);
});

test('removing an ingredient from a recipe leaves the same ingredient in other recipes alone', function () {
    $otherRecipe = Recipe::factory()->published()->create();
    RecipeIngredient::create(['recipe_id' => $this->recipe->id, 'ingredient_id' => $this->ingredient->id, 'unit_id' => $this->unit->id, 'amount' => 2]);
    RecipeIngredient::create(['recipe_id' => $otherRecipe->id, 'ingredient_id' => $this->ingredient->id, 'unit_id' => $this->unit->id, 'amount' => 2]);

    delete(route('admin.recipe.ingredients.destroy', ['recipe' => $this->recipe->id, 'ingredient' => $this->ingredient->id]))
        ->assertSessionHas('success');

    expect(RecipeIngredient::where('recipe_id', $this->recipe->id)->count())->toBe(0)
        ->and(RecipeIngredient::where('recipe_id', $otherRecipe->id)->count())->toBe(1);
});

test('the index page shows each line with its amount and unit name', function () {
    RecipeIngredient::create(['recipe_id' => $this->recipe->id, 'ingredient_id' => $this->ingredient->id, 'unit_id' => $this->unit->id, 'amount' => 3]);

    get(route('admin.recipe.ingredients.index', $this->recipe->slug))
        ->assertOk()
        ->assertSee('آرد')
        ->assertSee('پیمانه');
});

test('the index page for an unknown recipe redirects to the recipe list', function () {
    get(route('admin.recipe.ingredients.index', 'no-such-recipe'))
        ->assertRedirect(route('admin.recipes.index'))
        ->assertSessionHas('error');
});

test('the units endpoint behind the dynamic select returns only the units defined for that ingredient', function () {
    $otherIngredient = Ingredient::factory()->create();
    $otherUnit = Unit::factory()->create(['name' => 'لیوان']);
    $strayUnit = Unit::factory()->create(['name' => 'مخصوص ماده دیگه']);

    // «پیمانه» در beforeEach برای همین ماده تعریف شده
    IngredientUnit::create(['ingredient_id' => $this->ingredient->id, 'unit_id' => $otherUnit->id, 'unit_weight_in_gram' => 150]);
    IngredientUnit::create(['ingredient_id' => $otherIngredient->id, 'unit_id' => $strayUnit->id, 'unit_weight_in_gram' => 10]);

    $names = collect(getJson("/admin_page/select/ingredient/{$this->ingredient->id}/units")->assertOk()->json())
        ->pluck('name')->sort()->values()->all();

    expect($names)->toBe(collect(['پیمانه', 'لیوان'])->sort()->values()->all());
});

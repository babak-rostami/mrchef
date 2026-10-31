<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

beforeEach(fn() => $this->withoutVite());

test('guests are turned away from every dashboard route', function () {
    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn($route) => str_starts_with($route->uri(), 'dashboard') || str_starts_with($route->uri(), 'email/verify'))
        ->map(fn($route) => [
            'method' => collect($route->methods())->first(fn($method) => $method !== 'HEAD'),
            'uri' => '/' . preg_replace('/\{\w+\??\}/', '1', $route->uri()),
        ])
        ->values();

    // 3 صفحه + پروفایل + آواتار + ارسال ایمیل + لینک تایید
    expect($routes->count())->toBeGreaterThanOrEqual(7);

    foreach ($routes as ['method' => $method, 'uri' => $uri]) {
        $response = $this->call($method, $uri);

        $this->assertTrue(
            $response->isRedirect(route('home')),
            "{$method} {$uri} باید به خانه ریدایرکت میشد ولی status = {$response->status()} برگشت."
        );
        $response->assertSessionHas('error');
    }
});

test('ajax endpoints answer guests with a JSON 401 instead of a redirect', function () {
    postJson(route('dashboard.avatar.update'))->assertUnauthorized();
    postJson(route('dashboard.email-verification.send'))->assertUnauthorized();
});

test('a logged-in user can open every dashboard page, and they are noindex', function () {
    $user = User::factory()->create(['name' => 'علی رضایی']);

    foreach (['dashboard.index', 'dashboard.edit', 'dashboard.comments'] as $name) {
        actingAs($user)->get(route($name))
            ->assertOk()
            ->assertSee('علی رضایی')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }
});

test('the email alert shows on every dashboard page only while the email is unverified', function () {
    foreach (['dashboard.index', 'dashboard.edit', 'dashboard.comments'] as $name) {
        actingAs(User::factory()->unverified()->create())->get(route($name))
            ->assertSee('ارسال ایمیل فعال‌سازی');

        actingAs(User::factory()->create())->get(route($name))
            ->assertDontSee('ارسال ایمیل فعال‌سازی');
    }
});

test('the account button opens the login modal for guests and goes to the dashboard for users', function () {
    get('/')
        ->assertSee("openModal('user-login')", false)
        ->assertDontSee('href="' . route('dashboard.index') . '"', false);

    actingAs(User::factory()->create())->get('/')
        ->assertSee('href="' . route('dashboard.index') . '"', false);
});

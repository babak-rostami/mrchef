<?php

use App\Models\Comment;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->withoutVite();
    $this->me = User::factory()->create();
    $this->recipe = Recipe::factory()->published()->create(['title' => 'pasta alfredo']);
});

test('only the logged-in user\'s own comments are listed, linked to the recipe', function () {
    $other = User::factory()->create();
    Comment::factory()->onRecipe($this->recipe)->create(['user_id' => $this->me->id, 'body' => 'my-own-comment']);
    Comment::factory()->onRecipe($this->recipe)->create(['user_id' => $other->id, 'body' => 'someone-elses-comment']);

    actingAs($this->me)->get(route('dashboard.comments'))
        ->assertOk()
        ->assertSee('my-own-comment')
        ->assertSee('pasta alfredo')
        ->assertSee('href="' . route('recipes.show', $this->recipe->slug) . '"', false)
        ->assertDontSee('someone-elses-comment');
});

test('a reply is listed with the recipe of the comment it answers', function () {
    $other = User::factory()->create();
    $top = Comment::factory()->onRecipe($this->recipe)->create(['user_id' => $other->id]);
    Comment::factory()->replyTo($top)->create(['user_id' => $this->me->id, 'body' => 'my-reply-text']);

    actingAs($this->me)->get(route('dashboard.comments'))
        ->assertOk()
        ->assertSee('my-reply-text')
        ->assertSee('pasta alfredo');
});

test('comments are paginated 20 per page and the page number lives in the url', function () {
    Comment::factory()->count(25)->onRecipe($this->recipe)->create(['user_id' => $this->me->id]);

    actingAs($this->me)->get(route('dashboard.comments'))
        ->assertOk()
        ->assertViewHas('comments', fn($page) => count($page->items()) === 20 && $page->total() === 25 && $page->lastPage() === 2)
        ->assertSee('?page=2', false);

    actingAs($this->me)->get(route('dashboard.comments', ['page' => 2]))
        ->assertOk()
        ->assertViewHas('comments', fn($page) => count($page->items()) === 5);
});

test('a page number beyond the last page redirects to the last page', function () {
    Comment::factory()->count(25)->onRecipe($this->recipe)->create(['user_id' => $this->me->id]);

    actingAs($this->me)->get(route('dashboard.comments', ['page' => 99]))
        ->assertRedirect(route('dashboard.comments', ['page' => 2]));
});

test('a user without comments sees a helpful empty state', function () {
    actingAs($this->me)->get(route('dashboard.comments'))
        ->assertOk()
        ->assertSee('هنوز نظری ثبت نکرده‌اید')
        ->assertSee(route('recipes.index'), false);
});

test('comment text is always escaped and never rendered as html', function () {
    Comment::factory()->onRecipe($this->recipe)->create([
        'user_id' => $this->me->id,
        'body' => '<script>alert(1)</script>',
    ]);
    // متنِ entity-encoded نباید بعد از decode به تگ واقعی تبدیل بشه
    Comment::factory()->onRecipe($this->recipe)->create([
        'user_id' => $this->me->id,
        'body' => '&lt;img src=x onerror=alert(1)&gt;',
    ]);

    actingAs($this->me)->get(route('dashboard.comments'))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('<img src=x onerror=alert(1)>', false)
        ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);
});

test('the admin-edited rich content is shown as safe plain text', function () {
    Comment::factory()->onRecipe($this->recipe)->create([
        'user_id' => $this->me->id,
        'body' => 'plain-body-text',
        'content' => '<p>edited <strong>version</strong></p><img src=x onerror=alert(1)>',
    ]);

    actingAs($this->me)->get(route('dashboard.comments'))
        ->assertOk()
        ->assertSee('edited version')
        ->assertDontSee('plain-body-text')
        ->assertDontSee('<img src=x onerror=alert(1)>', false)
        ->assertSee('ویرایش‌شده توسط مدیر');
});

test('an unpublished recipe is shown by title only, without a link to its 404 page', function () {
    $draft = Recipe::factory()->draft()->create(['title' => 'secret draft title']);
    Comment::factory()->onRecipe($draft)->create(['user_id' => $this->me->id]);

    actingAs($this->me)->get(route('dashboard.comments'))
        ->assertOk()
        ->assertSee('secret draft title')
        ->assertDontSee(route('recipes.show', $draft->slug), false);
});

test('the list needs a constant number of queries however many comments there are', function () {
    // هر کامنت روی یه رسپی جدا؛ با N+1 تعداد کوئری‌ها خیلی بیشتر از سقف میشد
    Comment::factory()->count(12)->create(['user_id' => $this->me->id]);

    DB::enableQueryLog();

    actingAs($this->me)->get(route('dashboard.comments'))->assertOk();

    expect(count(DB::getQueryLog()))->toBeLessThan(14);
});

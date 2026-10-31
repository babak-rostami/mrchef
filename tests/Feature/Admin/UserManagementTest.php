<?php

use App\Models\Comment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

beforeEach(function () {
    $this->withoutVite();
    $this->admin = User::factory()->admin()->create(['name' => 'ادمین سایت']);
    $this->actingAs($this->admin);
});

function adminUserPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'علی رضایی',
        'username' => 'ali',
        'email' => 'ali@example.com',
        'phone' => '09123456789',
        'about' => 'آشپزی رو دوست دارم',
        'email_verified' => 1,
        'profile_review_status' => 0,
    ], $overrides);
}

// ------------------------------------------------------------------
// دسترسی
// ------------------------------------------------------------------

test('a regular user can not reach user management', function () {
    $target = User::factory()->create();

    actingAs(User::factory()->create());

    get(route('admin.users.index'))->assertRedirect(route('home'));
    get(route('admin.users.show', $target->id))->assertRedirect(route('home'));
    post(route('admin.users.approve', $target->id))->assertRedirect(route('home'));
});

// ------------------------------------------------------------------
// لیست، جستجو و فیلتر
// ------------------------------------------------------------------

test('the list searches by name, username, email and phone, ignoring case and persian digits', function () {
    User::factory()->create([
        'name' => 'سارا احمدی', 'username' => 'sara', 'email' => 'sara@example.com', 'phone' => '09121110000',
    ]);
    User::factory()->create([
        'name' => 'بهزاد کریمی', 'username' => 'behzad', 'email' => 'behzad@example.com', 'phone' => '09352220000',
    ]);

    foreach (['احمدی', 'SARA', 'sara@example', '09121110000', '۰۹۱۲۱۱۱۰۰۰۰'] as $term) {
        get(route('admin.users.index', ['q' => $term]))
            ->assertOk()
            ->assertSee('sara@example.com')
            ->assertDontSee('behzad@example.com');
    }
});

test('the list can be narrowed to users waiting for review', function () {
    User::factory()->create(['email' => 'waiting@example.com', 'profile_review_status' => User::PROFILE_REVIEW_PENDING]);
    User::factory()->create(['email' => 'reviewed@example.com']);

    get(route('admin.users.index', ['review' => 'pending']))
        ->assertOk()
        ->assertSee('waiting@example.com')
        ->assertDontSee('reviewed@example.com');

    get(route('admin.users.index', ['review' => 'reviewed']))
        ->assertOk()
        ->assertSee('reviewed@example.com')
        ->assertDontSee('waiting@example.com');
});

// test('the list can be narrowed by email verification', function () {
//     User::factory()->unverified()->create(['email' => 'unverified-one@example.com']);
//     User::factory()->create(['email' => 'verified-one@example.com']);

//     get(route('admin.users.index', ['verified' => 'unverified']))
//         ->assertOk()
//         ->assertSee('unverified-one@example.com')
//         ->assertDontSee('verified-one@example.com', false);

//     get(route('admin.users.index', ['verified' => 'verified']))
//         ->assertOk()
//         ->assertSee('verified-one@example.com');
// });

test('unknown filter values are ignored instead of breaking the page', function () {
    get('/admin_page/users?review=hacked&verified[]=x&q[]=y')->assertOk();
});

test('the list is paginated 20 per page and filters survive in the page links', function () {
    User::factory()->count(25)->create(['profile_review_status' => User::PROFILE_REVIEW_PENDING]);

    get(route('admin.users.index', ['review' => 'pending']))
        ->assertOk()
        ->assertViewHas('users', fn($page) => count($page->items()) === 20 && $page->total() === 25)
        ->assertSee('review=pending&amp;page=2', false);

    get(route('admin.users.index', ['review' => 'pending', 'page' => 2]))
        ->assertOk()
        ->assertViewHas('users', fn($page) => count($page->items()) === 5);
});

test('the list needs a constant number of queries however many users there are', function () {
    User::factory()->count(15)->create();

    DB::enableQueryLog();

    get(route('admin.users.index'))->assertOk();

    expect(count(DB::getQueryLog()))->toBeLessThan(14);
});

// ------------------------------------------------------------------
// مشاهده
// ------------------------------------------------------------------

test('the user page shows the details and links to the filtered comments page', function () {
    $user = User::factory()->create(['name' => 'سارا احمدی', 'about' => 'متن درباره سارا']);
    Comment::factory()->count(2)->create(['user_id' => $user->id]);

    get(route('admin.users.show', $user->id))
        ->assertOk()
        ->assertSee('سارا احمدی')
        ->assertSee('متن درباره سارا')
        ->assertSee($user->email)
        ->assertSee('نظرات کاربر (2)')
        ->assertSee(route('admin.comments.index', ['user' => $user->id]), false);
});

test('a user that does not exist is a 404', function () {
    get(route('admin.users.show', 999999))->assertNotFound();
});

// ------------------------------------------------------------------
// تایید
// ------------------------------------------------------------------

test('approving takes only that user out of the review queue', function () {
    $user = User::factory()->create(['profile_review_status' => User::PROFILE_REVIEW_PENDING]);
    $other = User::factory()->create(['profile_review_status' => User::PROFILE_REVIEW_PENDING]);

    post(route('admin.users.approve', $user->id))->assertSessionHas('success');

    expect($user->fresh()->profile_review_status)->toBe(User::PROFILE_REVIEW_NONE)
        ->and($other->fresh()->profile_review_status)->toBe(User::PROFILE_REVIEW_PENDING);
});

test('approving a user who is not in the queue is harmless', function () {
    $user = User::factory()->create();

    post(route('admin.users.approve', $user->id))->assertSessionHas('info');

    expect($user->fresh()->profile_review_status)->toBe(User::PROFILE_REVIEW_NONE);
});

// ------------------------------------------------------------------
// ویرایش
// ------------------------------------------------------------------

test('the edit page renders the form', function () {
    $user = User::factory()->create();

    get(route('admin.users.edit', $user->id))
        ->assertOk()
        ->assertSee('name="username"', false)
        ->assertSee('name="email_verified"', false);
});

test('an admin can edit a user, with lowercase email and username', function () {
    $user = User::factory()->unverified()->create(['profile_review_status' => User::PROFILE_REVIEW_PENDING]);

    put(route('admin.users.update', $user->id), adminUserPayload(['username' => 'ALI', 'email' => 'ALI@Example.com']))
        ->assertRedirect(route('admin.users.show', $user->id))
        ->assertSessionHas('success');

    $fresh = $user->fresh();

    expect($fresh->name)->toBe('علی رضایی')
        ->and($fresh->username)->toBe('ali')
        ->and($fresh->email)->toBe('ali@example.com')
        ->and($fresh->phone)->toBe('09123456789')
        ->and($fresh->about)->toBe('آشپزی رو دوست دارم')
        ->and($fresh->hasVerifiedEmail())->toBeTrue()
        ->and($fresh->profile_review_status)->toBe(User::PROFILE_REVIEW_NONE);
});

test('the admin decides whether the email counts as verified', function () {
    $user = User::factory()->create();

    put(route('admin.users.update', $user->id), adminUserPayload(['email_verified' => 0]))->assertSessionHas('success');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('the admin can put a user back into the review queue', function () {
    $user = User::factory()->create();

    put(route('admin.users.update', $user->id), adminUserPayload(['profile_review_status' => 1]))->assertSessionHas('success');

    expect($user->fresh()->profile_review_status)->toBe(User::PROFILE_REVIEW_PENDING);
});

test('a username, email or phone that belongs to another user is rejected, the own values are fine', function () {
    User::factory()->create(['username' => 'taken', 'email' => 'taken@example.com', 'phone' => '09120000000']);
    $user = User::factory()->create(['username' => 'mine', 'email' => 'mine@example.com', 'phone' => '09121111111']);

    put(route('admin.users.update', $user->id), adminUserPayload(['username' => 'TAKEN', 'email' => 'mine@example.com', 'phone' => '09121111111']))
        ->assertSessionHasErrors('username');

    put(route('admin.users.update', $user->id), adminUserPayload(['username' => 'mine', 'email' => 'TAKEN@example.com', 'phone' => '09121111111']))
        ->assertSessionHasErrors('email');

    put(route('admin.users.update', $user->id), adminUserPayload(['username' => 'mine', 'email' => 'mine@example.com', 'phone' => '09120000000']))
        ->assertSessionHasErrors('phone');

    put(route('admin.users.update', $user->id), adminUserPayload(['username' => 'mine', 'email' => 'mine@example.com', 'phone' => '09121111111']))
        ->assertSessionHasNoErrors();
});

test('invalid admin edits are rejected', function (array $overrides, string $field) {
    $user = User::factory()->create();

    put(route('admin.users.update', $user->id), adminUserPayload($overrides))->assertSessionHasErrors($field);
})->with([
    'name too short' => [['name' => 'ab'], 'name'],
    'username with a dash' => [['username' => 'not-valid'], 'username'],
    'bad email' => [['email' => 'not-an-email'], 'email'],
    'bad phone' => [['phone' => '12345'], 'phone'],
    'about too long' => [['about' => str_repeat('ب', 201)], 'about'],
    'unknown review status' => [['profile_review_status' => 5], 'profile_review_status'],
    'unknown verification value' => [['email_verified' => 'yes'], 'email_verified'],
]);

test('sensitive fields can not be changed through the admin form', function () {
    $user = User::factory()->create(['status' => 1]);
    $other = User::factory()->create(['name' => 'دیگری']);

    put(route('admin.users.update', $user->id), adminUserPayload([
        'status' => 0,
        'password' => 'hacked123',
        'image' => 'evil.webp',
        'id' => $other->id,
    ]))->assertSessionHasNoErrors();

    $fresh = $user->fresh();

    expect($fresh->status)->toBe(1)
        ->and($fresh->image)->toBeNull()
        ->and(Hash::check('password', $fresh->password))->toBeTrue()
        ->and($other->fresh()->name)->toBe('دیگری');
});

// ------------------------------------------------------------------
// حذف تصویر پروفایل
// ------------------------------------------------------------------

test('an admin can remove a profile picture together with its thumbnail', function () {
    Storage::fake('ftp');
    Storage::disk('ftp')->put('user/images/2026/01/a.webp', 'image');
    Storage::disk('ftp')->put('user/images/2026/01/a-thumb.webp', 'thumb');
    $user = User::factory()->create(['image' => 'user/images/2026/01/a.webp']);

    delete(route('admin.users.avatar.destroy', $user->id))->assertSessionHas('success');

    expect($user->fresh()->image)->toBeNull();
    Storage::disk('ftp')->assertMissing('user/images/2026/01/a.webp');
    Storage::disk('ftp')->assertMissing('user/images/2026/01/a-thumb.webp');

    delete(route('admin.users.avatar.destroy', $user->id))->assertSessionHas('info');
});

// ------------------------------------------------------------------
// نظرات کاربر = همان صفحه‌ی مدیریت نظرات با فیلتر کاربر
// ------------------------------------------------------------------

test('the admin comments page can be filtered to the comments of one user', function () {
    $user = User::factory()->create(['name' => 'نظر دهنده']);
    $other = User::factory()->create();
    Comment::factory()->create(['user_id' => $user->id, 'body' => 'comment-of-target-user']);
    Comment::factory()->create(['user_id' => $other->id, 'body' => 'comment-of-someone-else']);

    get(route('admin.comments.index', ['user' => $user->id]))
        ->assertOk()
        ->assertSee('comment-of-target-user')
        ->assertDontSee('comment-of-someone-else')
        ->assertSee('نظر دهنده')
        ->assertViewHas('comments', fn($comments) => $comments->count() === 1 && $comments->first()->user_id === $user->id);
});

test('without the filter the admin comments page still lists every comment', function () {
    Comment::factory()->create(['body' => 'first-comment-body']);
    Comment::factory()->create(['body' => 'second-comment-body']);

    get(route('admin.comments.index'))
        ->assertOk()
        ->assertSee('first-comment-body')
        ->assertSee('second-comment-body');
});

test('filtering by a user without comments shows a clear empty state', function () {
    $user = User::factory()->create();

    get(route('admin.comments.index', ['user' => $user->id]))
        ->assertOk()
        ->assertSee('این کاربر هنوز نظری ثبت نکرده است');
});

test('an unknown or malformed user filter goes back to the full list with an error', function (string $value) {
    get('/admin_page/comments?user=' . $value)
        ->assertRedirect(route('admin.comments.index'))
        ->assertSessionHas('error');
})->with(['999999', 'abc', '1abc']);

// ------------------------------------------------------------------
// داشبورد ادمین
// ------------------------------------------------------------------

test('the admin dashboard shows how many users wait for review', function () {
    User::factory()->count(2)->create(['profile_review_status' => User::PROFILE_REVIEW_PENDING]);

    get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('pendingUsersCount', 2)
        ->assertSee('2 کاربر در انتظار بررسی');
});

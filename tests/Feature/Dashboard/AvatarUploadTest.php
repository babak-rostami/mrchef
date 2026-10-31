<?php

use App\Models\User;
use App\Services\AvatarService;
use App\Services\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/*
| پردازش تصویر (decode/resize/encode) واقعیه و به GD با پشتیبانی WebP نیاز داره؛
| اگه نباشه این فایل skip میشه. دیسک ftp با Storage::fake عوض میشه.
*/

beforeEach(function () {
    if (! function_exists('imagewebp')) {
        $this->markTestSkipped('GD بدون پشتیبانی WebP؛ تست‌های آپلود تصویر اجرا نمی‌شن.');
    }

    Storage::fake('ftp');
});

function postAvatar($test, User $user, UploadedFile $file)
{
    return $test->actingAs($user)->post(
        route('dashboard.avatar.update'),
        ['avatar' => $file],
        ['Accept' => 'application/json']
    );
}

test('a user can upload an avatar: webp image and thumbnail named after the username and time', function () {
    $user = User::factory()->create(['username' => 'babak']);

    postAvatar($this, $user, UploadedFile::fake()->image('me.jpg', 600, 400))
        ->assertOk()
        ->assertJsonStructure(['message', 'image_url', 'thumb_url']);

    $fresh = $user->fresh();

    expect($fresh->image)->toStartWith('user/images/')->toMatch('/babak-\d+\.webp$/')
        ->and($fresh->profile_review_status)->toBe(User::PROFILE_REVIEW_PENDING);

    Storage::disk('ftp')->assertExists($fresh->image);
    Storage::disk('ftp')->assertExists($fresh->thumb_path);
});

test('the previous avatar and its thumbnail are deleted only after the new one is saved', function () {
    $user = User::factory()->create(['username' => 'babak', 'image' => 'user/images/2026/01/old.webp']);
    Storage::disk('ftp')->put('user/images/2026/01/old.webp', 'old');
    Storage::disk('ftp')->put('user/images/2026/01/old-thumb.webp', 'old');

    postAvatar($this, $user, UploadedFile::fake()->image('me.jpg', 600, 400))->assertOk();

    $fresh = $user->fresh();

    expect($fresh->image)->not->toBe('user/images/2026/01/old.webp');
    Storage::disk('ftp')->assertMissing('user/images/2026/01/old.webp');
    Storage::disk('ftp')->assertMissing('user/images/2026/01/old-thumb.webp');
    Storage::disk('ftp')->assertExists($fresh->image);
});

test('every upload gets a new url so the browser can never show the cached old picture', function () {
    $user = User::factory()->create(['username' => 'babak']);

    postAvatar($this, $user, UploadedFile::fake()->image('a.jpg', 300, 300))->assertOk();
    $first = $user->fresh()->image;

    postAvatar($this, $user->fresh(), UploadedFile::fake()->image('b.jpg', 300, 300))->assertOk();
    $second = $user->fresh()->image;

    expect($second)->not->toBe($first);
});

test('invalid files are rejected by the server and the old avatar stays', function (string $case) {
    $this->mock(ImageUploadService::class, fn($mock) => $mock->shouldNotReceive('upload'));

    $files = [
        'pdf' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'),
        // پسوند و نوع ادعاییِ jpg، محتوا متنه: اعتبارسنجی باید از روی محتوای واقعی انجام بشه
        'text disguised as jpg' => UploadedFile::fake()->createWithContent('photo.jpg', 'this is not an image'),
        'heic (iphone)' => UploadedFile::fake()->create('photo.heic', 100, 'image/heic'),
        'gif' => UploadedFile::fake()->image('anim.gif', 300, 300),
        'bigger than 2 MB' => UploadedFile::fake()->image('big.jpg', 800, 800)->size(3000),
        'too small' => UploadedFile::fake()->image('tiny.jpg', 50, 50),
    ];

    $user = User::factory()->create(['image' => 'user/images/2026/01/old.webp']);

    postAvatar($this, $user, $files[$case])
        ->assertStatus(422)
        ->assertJsonValidationErrors('avatar');

    expect($user->fresh()->image)->toBe('user/images/2026/01/old.webp');
})->with(['pdf', 'text disguised as jpg', 'heic (iphone)', 'gif', 'bigger than 2 MB', 'too small']);

test('the iphone format error tells the user which formats are valid', function () {
    $user = User::factory()->create();

    $response = postAvatar($this, $user, UploadedFile::fake()->create('photo.heic', 100, 'image/heic'));

    expect($response->json('errors.avatar.0'))->toContain('JPG')->toContain('آیفون');
});

test('when the upload fails the old avatar is kept and no technical detail leaks', function () {
    $user = User::factory()->create(['image' => 'user/images/2026/01/old.webp']);
    Storage::disk('ftp')->put('user/images/2026/01/old.webp', 'old');
    Storage::disk('ftp')->put('user/images/2026/01/old-thumb.webp', 'old');

    $this->mock(ImageUploadService::class, function ($mock) {
        $mock->shouldReceive('upload')->andThrow(new RuntimeException('ftp failed at /var/www/secret/path'));
    });

    $response = postAvatar($this, $user, UploadedFile::fake()->image('me.jpg', 600, 400))->assertStatus(500);

    expect($response->getContent())->not->toContain('secret')->not->toContain('/var/www')
        ->and($user->fresh()->image)->toBe('user/images/2026/01/old.webp');

    Storage::disk('ftp')->assertExists('user/images/2026/01/old.webp');
    Storage::disk('ftp')->assertExists('user/images/2026/01/old-thumb.webp');
});

test('a second upload while one is in progress is rejected', function () {
    $user = User::factory()->create();

    $lock = Cache::lock(AvatarService::lockKey($user), 30);
    expect($lock->get())->toBeTrue();

    postAvatar($this, $user, UploadedFile::fake()->image('me.jpg', 600, 400))->assertStatus(409);
});

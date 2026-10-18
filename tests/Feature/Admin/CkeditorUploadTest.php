<?php

use App\Models\CkeditorImage;
use App\Models\User;
use App\Services\ImageUploadService;
use Illuminate\Http\UploadedFile;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\post;

beforeEach(fn() => $this->actingAs(User::factory()->admin()->create()));

const CKEDITOR_UPLOAD_URL = '/admin_page/bf-ckeditor-upload';

test('an uploaded image is stored as a pending editor image bound to the requested field', function () {
    $this->mock(ImageUploadService::class, function ($mock) {
        $mock->shouldReceive('upload')->once()
            ->withArgs(fn($file, $directory) => $file instanceof UploadedFile && $directory === 'recipe/editor/')
            ->andReturn('recipe/editor/2026/07/abc.webp');
        // CkeditorImage::image_url از ImageUploadService::url استفاده می‌کنه
        $mock->shouldReceive('url')->andReturn('https://cdn.test/recipe/editor/2026/07/abc.webp');
    });

    post(CKEDITOR_UPLOAD_URL . '/recipe/body', ['upload' => UploadedFile::fake()->image('photo.png')])
        ->assertOk()
        ->assertJson(['uploaded' => 1, 'url' => 'https://cdn.test/recipe/editor/2026/07/abc.webp']);

    // هنوز به هیچ مدلی وصل نیست؛ EditorService بعد از ذخیره‌ی خودِ رسپی وصلش می‌کنه
    assertDatabaseHas('ckeditor_images', [
        'image' => 'recipe/editor/2026/07/abc.webp',
        'field' => 'body',
        'editorable_id' => null,
        'editorable_type' => null,
    ]);
});

test('invalid uploads are rejected before anything is stored', function (string $case) {
    $this->mock(ImageUploadService::class, fn($mock) => $mock->shouldNotReceive('upload'));

    $requests = [
        'no file' => [],
        'not an image' => ['upload' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')],
        'gif is not an allowed type' => ['upload' => UploadedFile::fake()->image('anim.gif')],
        'bigger than 2 MB' => ['upload' => UploadedFile::fake()->image('huge.jpg')->size(3000)],
    ];

    $response = post(CKEDITOR_UPLOAD_URL . '/recipe/body', $requests[$case])->assertStatus(422);

    expect($response->json('error.message'))->toStartWith('خطا در آپلود تصویر');
    expect(CkeditorImage::count())->toBe(0);
})->with(['no file', 'not an image', 'gif is not an allowed type', 'bigger than 2 MB']);

test('only registered model and field combinations can be uploaded to', function (string $path) {
    // مدل و فیلد از آدرس میان؛ اگه whitelist (MODELS + EDITOR_FIELDS) دور زده بشه،
    // آپلود به مسیرهای دلخواه ممکنه
    $this->mock(ImageUploadService::class, fn($mock) => $mock->shouldNotReceive('upload'));

    post(CKEDITOR_UPLOAD_URL . $path, ['upload' => UploadedFile::fake()->image('photo.png')])
        ->assertStatus(422);

    expect(CkeditorImage::count())->toBe(0);
})->with([
    'unknown model' => ['/user/body'],
    'known model, unregistered field' => ['/recipe/title'],
    'field of another model' => ['/category/content'],
]);

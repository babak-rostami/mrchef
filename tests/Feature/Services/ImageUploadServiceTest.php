<?php

use App\Models\Recipe;
use App\Services\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| فرض: GD با پشتیبانی WebP نصبه (توی Dockerfile پروژه هست). اگه نباشه این فایل
| skip میشه، نه اینکه الکی قرمز بشه.
| دیسک ftp با Storage::fake عوض میشه؛ پردازش تصویر (decode/resize/encode) واقعیه.
*/

beforeEach(function () {
    if (! function_exists('imagewebp')) {
        $this->markTestSkipped('GD بدون پشتیبانی WebP؛ تست‌های پردازش تصویر اجرا نمی‌شن.');
    }

    Storage::fake('ftp');
    $this->service = app(ImageUploadService::class);
    $this->folder = 'recipe/images/' . date('Y') . '/' . date('m');
});

function storedImageInfo(string $path): array
{
    return getimagesizefromstring(Storage::disk('ftp')->get($path));
}

test('upload stores a webp image and its thumbnail under date folders', function () {
    $path = $this->service->upload(
        UploadedFile::fake()->image('photo.jpg', 800, 600),
        'recipe/images',
        ['filename' => 'my-cake']
    );

    expect($path)->toBe("{$this->folder}/my-cake.webp");

    Storage::disk('ftp')->assertExists($path);
    Storage::disk('ftp')->assertExists("{$this->folder}/my-cake-thumb.webp");

    // خروجی واقعاً webp و کوچک‌شده‌ی پیش‌فرض (۴۰۰px)، تامبنیل ۲۰۰px
    expect(storedImageInfo($path)[2])->toBe(IMAGETYPE_WEBP)
        ->and(storedImageInfo($path)[0])->toBe(400)
        ->and(storedImageInfo("{$this->folder}/my-cake-thumb.webp")[0])->toBe(200);
});

test('the thumbnail path written by upload is the one Imageable computes for models', function () {
    // دو جا اسم تامبنیل رو می‌سازن (سرویس موقع آپلود، Imageable موقع نمایش/حذف)؛
    // اگه یه روز از هم جدا بشن، تامبنیل‌ها یا 404 میشن یا هیچ‌وقت پاک نمیشن
    $path = $this->service->upload(UploadedFile::fake()->image('photo.jpg', 800, 600), 'recipe/images');

    $recipe = new Recipe(['image' => $path]);

    Storage::disk('ftp')->assertExists($recipe->thumb_path);
});

test('upload can skip the thumbnail', function () {
    $path = $this->service->upload(
        UploadedFile::fake()->image('photo.jpg', 800, 600),
        'recipe/images',
        ['filename' => 'no-thumb', 'has_thumb' => false]
    );

    Storage::disk('ftp')->assertExists($path);
    Storage::disk('ftp')->assertMissing("{$this->folder}/no-thumb-thumb.webp");
});

test('an image is scaled down to the requested width but never scaled up', function () {
    $big = $this->service->upload(UploadedFile::fake()->image('big.jpg', 800, 600), 'recipe/images', ['width' => 300]);
    $small = $this->service->upload(UploadedFile::fake()->image('small.jpg', 100, 100), 'recipe/images', ['width' => 300]);

    expect(array_slice(storedImageInfo($big), 0, 2))->toBe([300, 225])
        ->and(array_slice(storedImageInfo($small), 0, 2))->toBe([100, 100]);
});

test('uploading the same filename twice never overwrites the first image', function () {
    $first = $this->service->upload(UploadedFile::fake()->image('a.jpg', 400, 400), 'recipe/images', ['filename' => 'cake']);
    $second = $this->service->upload(UploadedFile::fake()->image('b.jpg', 100, 100), 'recipe/images', ['filename' => 'cake']);

    expect($first)->toBe("{$this->folder}/cake.webp")
        ->and($second)->toBe("{$this->folder}/cake-2.webp");

    Storage::disk('ftp')->assertExists($first);
    Storage::disk('ftp')->assertExists($second);
    expect(storedImageInfo($first)[0])->toBe(400);
});

test('replace overwrites the image and thumbnail at the same path without leaving extra files', function () {
    $path = $this->service->upload(UploadedFile::fake()->image('a.jpg', 800, 600), 'recipe/images', ['filename' => 'cake']);
    $before = Storage::disk('ftp')->get($path);

    $result = $this->service->replace(UploadedFile::fake()->image('b.jpg', 100, 100), $path, 'recipe/images');

    expect($result)->toBe($path)
        ->and(Storage::disk('ftp')->get($path))->not->toBe($before)
        ->and(storedImageInfo($path)[0])->toBe(100)
        ->and(Storage::disk('ftp')->allFiles('recipe/images'))->toHaveCount(2); // عکس + تامبنیل
});

test('replace falls back to a fresh upload when the old path is a remote url or missing', function (?string $oldPath) {
    $result = $this->service->replace(UploadedFile::fake()->image('b.jpg', 100, 100), $oldPath, 'recipe/images');

    expect($result)->toStartWith('recipe/images/');
    Storage::disk('ftp')->assertExists($result);
})->with([
    'remote url' => ['https://cdn.example.com/old.webp'],
    'no old path' => [null],
]);

test('delete removes a stored file but quietly ignores urls and empty paths', function () {
    $path = $this->service->upload(UploadedFile::fake()->image('a.jpg', 100, 100), 'recipe/images', ['has_thumb' => false]);

    expect($this->service->delete('https://cdn.example.com/x.webp'))->toBeFalse()
        ->and($this->service->delete(null))->toBeFalse();

    Storage::disk('ftp')->assertExists($path);

    expect($this->service->delete($path))->toBeTrue();
    Storage::disk('ftp')->assertMissing($path);
});

test('url joins the disk base url and the stored path without doubled slashes', function () {
    config(['filesystems.disks.ftp.url' => 'https://cdn.test/chef/']);

    expect($this->service->url('/recipe/images/a.webp', 'ftp'))->toBe('https://cdn.test/chef/recipe/images/a.webp')
        ->and($this->service->url(null))->toBeNull();
});

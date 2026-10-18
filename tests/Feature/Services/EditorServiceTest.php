<?php

use App\Models\Category;
use App\Models\CkeditorImage;
use App\Models\Comment;
use App\Models\Recipe;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/*
| EditorService مسئول «عکس‌های داخل متن» رسپی/دسته‌بندی/کامنته: وصل کردنشون به
| مدل، lazy کردن، و پاک کردن عکس‌هایی که از متن حذف شدن. اشتباه توی این منطق
| یعنی یا فایل‌های یتیم روی FTP جمع میشن، یا عکسِ یه رسپیِ دیگه پاک میشه.
| از ImageUploadService و دیسک fake واقعی استفاده می‌کنیم (بدون mock).
*/

beforeEach(fn() => Storage::fake('ftp'));

/** عکسی که CKEditor تازه آپلود کرده و هنوز به هیچ مدلی وصل نیست */
function pendingEditorImage(string $uploadPath, string $field = 'body'): CkeditorImage
{
    $path = "{$uploadPath}/2026/07/" . Str::lower(Str::random(8)) . '.webp';
    Storage::disk('ftp')->put($path, 'binary');

    return CkeditorImage::create([
        'image' => $path,
        'field' => $field,
        'editorable_id' => null,
        'editorable_type' => null,
    ]);
}

function editorImgTag(CkeditorImage $image): string
{
    return '<img src="https://cdn.test/files/' . $image->image . '">';
}

test('a freshly uploaded image is attached to the recipe that uses it and made lazy', function () {
    $recipe = Recipe::factory()->create(['body' => '<p>متن</p>']);
    $image = pendingEditorImage('recipe/editor');

    $recipe->update(['body' => '<p>متن</p>' . editorImgTag($image)]);

    $image = $image->fresh();

    expect($image->editorable_id)->toBe($recipe->id)
        ->and($image->editorable_type)->toBe(Recipe::class);

    expect($recipe->fresh()->body)->toContain('<img loading="lazy"');
});

test('an image removed from the content is deleted from the database and from disk', function () {
    $image = pendingEditorImage('recipe/editor');
    $recipe = Recipe::factory()->create(['body' => '<p>متن</p>' . editorImgTag($image)]);

    expect($image->fresh()->editorable_id)->toBe($recipe->id);

    $recipe->update(['body' => '<p>متن بدون عکس</p>']);

    expect(CkeditorImage::find($image->id))->toBeNull();
    Storage::disk('ftp')->assertMissing($image->image);
});

test('an image still used in the content is kept', function () {
    $keep = pendingEditorImage('recipe/editor');
    $drop = pendingEditorImage('recipe/editor');
    $recipe = Recipe::factory()->create(['body' => editorImgTag($keep) . editorImgTag($drop)]);

    $recipe->update(['body' => '<p>فقط یکی</p>' . editorImgTag($keep)]);

    expect(CkeditorImage::find($keep->id))->not->toBeNull()
        ->and(CkeditorImage::find($drop->id))->toBeNull();
    Storage::disk('ftp')->assertExists($keep->image);
    Storage::disk('ftp')->assertMissing($drop->image);
});

test('an image owned by another recipe is neither stolen nor deleted when pasted and later removed', function () {
    $image = pendingEditorImage('recipe/editor');
    $owner = Recipe::factory()->create(['body' => '<p>مالک</p>' . editorImgTag($image)]);
    $copy = Recipe::factory()->create(['body' => '<p>کپی‌شده</p>' . editorImgTag($image)]);

    // کپی/پیست کردن آدرس عکس توی رسپی دیگه، مالکیت رو عوض نمی‌کنه
    expect($image->fresh()->editorable_id)->toBe($owner->id);

    // و برداشتنش از رسپی دوم، عکسِ رسپی اول رو پاک نمی‌کنه
    $copy->update(['body' => '<p>بدون عکس</p>']);

    expect(CkeditorImage::find($image->id))->not->toBeNull();
    Storage::disk('ftp')->assertExists($image->image);
});

test('images hosted elsewhere are ignored without errors', function () {
    $recipe = Recipe::factory()->create(['body' => '<p>متن</p>']);

    $recipe->update(['body' => '<img src="https://other.example/photo.jpg">']);

    expect(CkeditorImage::count())->toBe(0);
});

test('clearing the whole editor content also cleans up its images', function () {
    $image = pendingEditorImage('category/editor');
    $category = Category::factory()->create(['body' => '<p>متن</p>' . editorImgTag($image)]);

    expect($image->fresh()->editorable_id)->toBe($category->id);

    $category->update(['body' => null]);

    expect(CkeditorImage::find($image->id))->toBeNull();
    Storage::disk('ftp')->assertMissing($image->image);
});

test('clearing the rich content of a comment also cleans up its images', function () {
    // CommentObserver قبلاً فقط وقتی content پر بود sync می‌کرد
    $comment = Comment::factory()->create();
    $image = pendingEditorImage('comment/editor', 'content');

    $comment->update(['content' => '<p>نسخه‌ی ویرایش‌شده</p>' . editorImgTag($image)]);

    expect($image->fresh()->editorable_id)->toBe($comment->id);

    $comment->update(['content' => null]);

    expect(CkeditorImage::find($image->id))->toBeNull();
    Storage::disk('ftp')->assertMissing($image->image);
});

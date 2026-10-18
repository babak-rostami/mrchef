<?php

namespace App\Models;

use App\Observers\RecipeObserver;
use App\Services\ImageService;
use App\Traits\Imageable;
use Babak\Elasticsearch\Traits\ElasticsearchableTrait;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[ObservedBy(RecipeObserver::class)]
class Recipe extends Model
{
    use Imageable, HasFactory, ElasticsearchableTrait;

    const STATUS_DRAFT = 0;
    const STATUS_PUBLISHED = 1;
    const STATUS_PENDING = 2;
    public const IMAGE_DIRECTORY = 'recipe/images';
    public const IMAGE_UPLOAD_OPTIONS = [
        'width'   => 1000,
        'format'  => 'webp',
        'quality' => 90,
        'has_thumb' => true
    ];

    /**
     * فیلدهای ادیتوریِ این مدل: اسم فیلد => مسیر آپلود عکس‌هاش.
     * رسپی فعلاً فقط یه فیلد ادیتوری داره (body)، ولی اگه روزی لازم شد
     * فیلد دیگه‌ای هم اضافه کنی، فقط یه خط دیگه به همین آرایه اضافه کن.
     * @see \App\Services\Editor\EditorService
     */
    public const EDITOR_FIELDS = [
        'body' => 'recipe/editor',
    ];

    /**
     * هر چند تا رسپی توی یک فایل سایت‌مپ قرار بگیرن.
     * این عدد رو عوض نکن! چون شماره‌ی سایت‌مپ هر رسپی از روی id خودش
     * محاسبه میشه، تغییر این عدد باعث میشه رسپی‌های قدیمی بین فایل‌ها
     * جابه‌جا بشن — دقیقاً همون چیزی که نباید اتفاق بیفته.
     * @see \App\Http\Controllers\Frontend\SitemapController
     */
    public const SITEMAP_CHUNK_SIZE = 1000;

    protected $fillable = ['category_id', 'user_id', 'title', 'slug', 'description', 'body', 'status', 'image', 'time_prepare', 'time_cook', 'servings', 'aparat_url', 'display_title', 'display_body'];

    protected static function elasticsearchProperties(): array
    {
        return [
            'title' => [
                'type' => 'text',
                'analyzer' => 'autocomplete_index',
                'search_analyzer' => 'autocomplete_search',
            ]
        ];
    }


    protected static function elasticsearchFields(): array
    {
        return ['title'];
    }

    public static function elasticsearchIndex(): string
    {
        return 'recipes';
    }

    public function editorImages(): MorphMany
    {
        return $this->morphMany(CkeditorImage::class, 'editorable');
    }

    /**
     * کامنت‌های این رسپی. برای گرفتن کامنت‌های اصلیِ صفحه‌بندی‌شده، به‌جای
     * این رابطه از App\Services\comment\CommentService::getTopLevelComments()
     * استفاده کن.
     */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'recipe_ingredients', 'recipe_id', 'ingredient_id')->withPivot(['amount']);
    }

    public function ingredientsWithUnit(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'recipe_ingredients', 'recipe_id', 'ingredient_id')
            ->withPivot(['amount', 'unit_id'])
            ->join('units', 'units.id', '=', 'recipe_ingredients.unit_id')
            ->select([
                'ingredients.id',
                'ingredients.name',
                'ingredients.image',
                'recipe_ingredients.amount',
                'units.name as unit_name'
            ]);
    }


    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    // برای اسکیمای Recipe لازم داریم بدونیم نویسنده کیه (author)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function defaultImage(): string
    {
        return config('images.ftp_path') . '/files/icon/default-recipe.jpg';
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function scopeLatest($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    /**
     * متن ساده‌ی طرز تهیه، بدون تگ‌های HTML — فقط برای اسکیمای Recipe
     * (recipeInstructions باید متن ساده باشه، نه HTML خام).
     */
    public function getPlainBodyAttribute(): string
    {
        $withBreaks = str_ireplace(
            ['</p>', '</div>', '</li>', '<br>', '<br/>', '<br />', '</h1>', '</h2>', '</h3>', '</h4>'],
            "\n",
            (string) $this->body
        );

        return trim(preg_replace("/\n{2,}/", "\n", strip_tags($withBreaks)));
    }

    /**
     * شماره‌ی فایل سایت‌مپی که این رسپی توش قرار می‌گیره.
     * چون فقط به id خود رسپی وابسته‌ست (نه موقعیتش نسبت به بقیه)،
     * حتی اگه رسپی‌های دیگه حذف بشن، این عدد برای یک رسپی مشخص هیچ‌وقت عوض نمی‌شه.
     */
    public function getSitemapChunkAttribute(): int
    {
        return intdiv($this->id - 1, self::SITEMAP_CHUNK_SIZE) + 1;
    }

    public function getTotalTimeAttribute()
    {
        return $this->time_cook + $this->time_prepare . ' دقیقه';
    }
}

<?php

namespace App\Http\Controllers\Frontend\Shop;

use App\DTOs\Shop\CatalogQueryData;
use App\Enums\Shop\ProductSort;
use App\Enums\Shop\ProductStatus;
use App\Enums\Shop\ShopSettingKey;
use App\Http\Controllers\Controller;
use App\Models\Shop\Category;
use App\Models\Shop\Product;
use App\Services\Shop\CatalogService;
use App\Services\Shop\ShopSettings;
use App\Support\Schema\ProductSchema;
use App\Support\Shop\ListFilters;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** ویترین فروشگاه: لیست محصولات، صفحه‌ی دسته و صفحه‌ی محصول. فقط خواندنیه و هیچ منطق قیمتی نداره. */
class CatalogController extends Controller
{
    public function __construct(
        private CatalogService $catalog,
        private ShopSettings $settings,
    ) {}

    public function index(Request $request): View
    {
        return $this->listing($request, null);
    }

    public function category(Request $request, string $slug): View
    {
        $category = $this->catalog->activeCategory($slug) ?? abort(404);

        return $this->listing($request, $category);
    }

    public function product(string $slug): View
    {
        $product = $this->catalog->findBySlug($slug) ?? abort(404);

        // محصول منتشرنشده فقط برای ادمین قابل‌پیش‌نمایشه (مثل رسپی‌ها)
        if (! $this->isVisible($product)) {
            abort(404);
        }

        $page = $this->catalog->productPage($product);

        return view('frontend.shop.product', [
            'page' => $page,
            'selectorConfig' => $page->selectorConfig((int) config('shop.cart.max_line_quantity')),
            'productSchema' => ProductSchema::build($page, route('shop.product', $product->slug)),
            'shopEnabled' => $this->settings->bool(ShopSettingKey::ShopEnabled),
            'shippingTerms' => $this->settings->string(ShopSettingKey::ShippingTerms),
        ]);
    }

    private function listing(Request $request, ?Category $category): View
    {
        $sort = ProductSort::tryFrom(ListFilters::choice($request, 'sort', ProductSort::values())) ?? ProductSort::Newest;
        $filters = new CatalogQueryData($category, $sort, ListFilters::text($request, 'q', 60));

        return view('frontend.shop.index', [
            'category' => $category,
            'pageTitle' => $category ? ($category->title ?: $category->name) : 'فروشگاه',
            'rootCategories' => $this->catalog->rootCategories(),
            'products' => $this->catalog->listing($filters),
            'filters' => $filters,
            'shopEnabled' => $this->settings->bool(ShopSettingKey::ShopEnabled),
        ]);
    }

    private function isVisible(Product $product): bool
    {
        return $product->status === ProductStatus::Published
            || (bool) auth()->user()?->hasRole('admin');
    }
}

<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Enums\Shop\AttributeType;
use App\Enums\Shop\ProductStatus;
use App\Exceptions\Shop\ShopException;
use App\Http\Controllers\Controller;
use App\Http\Requests\shop\StoreProductRequest;
use App\Http\Requests\shop\UpdateProductRequest;
use App\Models\Shop\Attribute;
use App\Models\Shop\Category;
use App\Models\Shop\Product;
use App\Services\Shop\ProductAdminService;
use App\Services\Shop\ProductService;
use App\Support\Shop\ListFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * مدیریت محصولات. کنترلر فقط درخواست رو به سرویس‌ها میده؛ قیمت، تنوع و موجودی توی ProductService هستن.
 * شناسه‌ها عمداً بدون Route Model Binding و دستی خونده میشن (مثل بقیه‌ی کنترلرهای ادمین).
 */
class ProductController extends Controller
{
    public function __construct(
        private ProductService $products,
        private ProductAdminService $adminProducts,
    ) {}

    public function index(Request $request): View
    {
        $filters = [
            'q' => ListFilters::text($request, 'q'),
            'status' => ListFilters::choice($request, 'status', array_map(fn (ProductStatus $status) => (string) $status->value, ProductStatus::cases())),
            'stock' => ListFilters::choice($request, 'stock', ['in', 'out']),
            'category' => ListFilters::id($request, 'category'),
        ];

        return view('admin.shop.product.index', [
            'products' => $this->adminProducts->paginate($filters),
            'filters' => $filters,
            'categories' => Category::query()->orderBy('priority')->orderBy('name')->get(['id', 'name']),
            'statuses' => ProductStatus::cases(),
        ]);
    }

    public function create(): View
    {
        return view('admin.shop.product.create', $this->formData());
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        try {
            $product = $this->products->create($request->toData(), $request->user()->getKey());
        } catch (ShopException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.shop.products.edit', $product->getKey())
            ->with('success', 'محصول ساخته شد؛ حالا تصاویر، ویژگی‌ها و تنوع‌ها را تکمیل کنید.');
    }

    public function edit(int $id): View
    {
        $product = Product::query()
            ->with(['categories', 'images', 'productAttributes', 'variants.optionValues.attribute', 'variants.image'])
            ->findOrFail($id);

        return view('admin.shop.product.edit', $this->formData($product) + [
            'infoAttributes' => Attribute::query()->where('type', AttributeType::Info->value)->with('values')->orderBy('sort_order')->orderBy('id')->get(),
            'variantAttributes' => Attribute::query()->where('type', AttributeType::Variant->value)->with('values')->orderBy('sort_order')->orderBy('id')->get(),
            'infoRows' => $product->productAttributes->keyBy('attribute_id'),
            'usedValueIds' => $product->variants->flatMap(fn ($variant) => $variant->optionValues->pluck('id'))->unique()->values()->all(),
        ]);
    }

    public function update(UpdateProductRequest $request, int $id): RedirectResponse
    {
        $product = Product::query()->findOrFail($id);

        try {
            $this->products->update($product, $request->toData(), $request->user()->getKey());
        } catch (ShopException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.shop.products.edit', $product->getKey())->with('success', 'تغییرات محصول ذخیره شد.');
    }

    /** @return array<string, mixed> */
    private function formData(?Product $product = null): array
    {
        return [
            'product' => $product,
            'categories' => Category::query()->orderBy('priority')->orderBy('name')->get(['id', 'name']),
            'selectedCategoryIds' => $product ? $product->categories->pluck('id')->map(fn ($id) => (int) $id)->all() : [],
            'statusOptions' => array_map(
                fn (ProductStatus $status) => ['value' => $status->value, 'label' => $status->label()],
                ProductStatus::cases()
            ),
        ];
    }
}

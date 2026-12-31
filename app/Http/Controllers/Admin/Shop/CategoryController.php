<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\shop\StoreCategoryRequest;
use App\Http\Requests\shop\UpdateCategoryRequest;
use App\Models\Shop\Category;
use App\Services\Shop\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private CategoryService $categories) {}

    public function index(): View
    {
        return view('admin.shop.category.index', [
            'categories' => Category::query()->with('parent:id,name')->withCount('products')->orderBy('priority')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.shop.category.create', ['category' => null, 'parents' => $this->parents()]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $this->categories->create($request->toData(), $request->file('image'));

        return redirect()->route('admin.shop.categories.index')->with('success', 'دسته‌بندی با موفقیت ساخته شد.');
    }

    public function edit(int $id): View
    {
        $category = Category::query()->findOrFail($id);

        return view('admin.shop.category.edit', ['category' => $category, 'parents' => $this->parents($category)]);
    }

    public function update(UpdateCategoryRequest $request, int $id): RedirectResponse
    {
        $category = Category::query()->findOrFail($id);

        $this->categories->update($category, $request->toData(), $request->file('image'));

        return redirect()->route('admin.shop.categories.index')->with('success', 'تغییرات دسته‌بندی ذخیره شد.');
    }

    /** فقط دسته‌های اصلی (بدون والد) می‌تونن والد باشن، به‌جز خودِ دسته */
    private function parents(?Category $except = null)
    {
        return Category::query()
            ->whereNull('parent_id')
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except->getKey()))
            ->orderBy('priority')
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}

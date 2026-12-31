<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Enums\Shop\AttributeType;
use App\Http\Controllers\Controller;
use App\Http\Requests\shop\AttributeRequest;
use App\Http\Requests\shop\UpdateAttributeRequest;
use App\Models\Shop\Attribute;
use App\Services\Shop\AttributeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AttributeController extends Controller
{
    public function __construct(private AttributeService $attributes) {}

    public function index(): View
    {
        return view('admin.shop.attribute.index', [
            'attributes' => Attribute::query()->withCount('values')->orderBy('sort_order')->orderBy('id')->get(),
            'types' => AttributeType::cases(),
        ]);
    }

    public function store(AttributeRequest $request): RedirectResponse
    {
        $attribute = $this->attributes->create($request->toData());

        return redirect()
            ->route('admin.shop.attributes.edit', $attribute->getKey())
            ->with('success', 'ویژگی ساخته شد؛ حالا مقدارهایش را اضافه کنید.');
    }

    public function edit(int $id): View
    {
        return view('admin.shop.attribute.edit', [
            'attribute' => Attribute::query()->with('values')->findOrFail($id),
        ]);
    }

    public function update(UpdateAttributeRequest $request, int $id): RedirectResponse
    {
        $attribute = Attribute::query()->findOrFail($id);

        $this->attributes->update($attribute, trim($request->validated('name')), (int) $request->validated('sort_order', 0));

        return redirect()->route('admin.shop.attributes.edit', $attribute->getKey())->with('success', 'ویژگی ذخیره شد.');
    }
}

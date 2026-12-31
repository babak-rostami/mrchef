<?php

namespace App\Http\Controllers\Admin\Shop;

use App\Exceptions\Shop\ShopException;
use App\Http\Controllers\Controller;
use App\Http\Requests\shop\AttributeValueRequest;
use App\Models\Shop\Attribute;
use App\Models\Shop\AttributeValue;
use App\Services\Shop\AttributeService;
use Illuminate\Http\RedirectResponse;

class AttributeValueController extends Controller
{
    public function __construct(private AttributeService $attributes) {}

    public function store(AttributeValueRequest $request, int $attribute): RedirectResponse
    {
        $attribute = Attribute::query()->findOrFail($attribute);

        $this->attributes->addValue($attribute, trim($request->validated('value')), (int) $request->validated('sort_order', 0));

        return $this->back($attribute, 'success', 'مقدار اضافه شد.');
    }

    public function update(AttributeValueRequest $request, int $attribute, int $value): RedirectResponse
    {
        [$attribute, $value] = $this->find($attribute, $value);

        $this->attributes->updateValue($value, trim($request->validated('value')), (int) $request->validated('sort_order', 0));

        return $this->back($attribute, 'success', 'مقدار ذخیره شد.');
    }

    public function destroy(int $attribute, int $value): RedirectResponse
    {
        [$attribute, $value] = $this->find($attribute, $value);

        try {
            $this->attributes->deleteValue($value);
        } catch (ShopException $e) {
            return $this->back($attribute, 'error', $e->getMessage());
        }

        return $this->back($attribute, 'success', 'مقدار حذف شد.');
    }

    /** @return array{0: Attribute, 1: AttributeValue} */
    private function find(int $attributeId, int $valueId): array
    {
        $attribute = Attribute::query()->findOrFail($attributeId);
        $value = AttributeValue::query()->where('attribute_id', $attribute->getKey())->findOrFail($valueId);

        return [$attribute, $value];
    }

    private function back(Attribute $attribute, string $type, string $message): RedirectResponse
    {
        return redirect()->route('admin.shop.attributes.edit', $attribute->getKey())->with($type, $message);
    }
}

<?php

namespace App\Http\Requests\shop;

use App\Support\Shop\ShopRules;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends ProductRequest
{
    protected function slugRules(): array
    {
        return [...ShopRules::slug(), Rule::unique('shop_products', 'slug')->ignore($this->route('product'))];
    }
}

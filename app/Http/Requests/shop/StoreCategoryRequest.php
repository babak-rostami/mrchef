<?php

namespace App\Http\Requests\shop;

use App\Support\Shop\ShopRules;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends CategoryRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'slug' => [...ShopRules::slug(), Rule::unique('shop_categories', 'slug')],
        ];
    }
}

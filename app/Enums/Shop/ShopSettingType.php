<?php

namespace App\Enums\Shop;

enum ShopSettingType: string
{
    case String = 'string';
    case Text = 'text';
    case Integer = 'integer';
    case Boolean = 'boolean';
}

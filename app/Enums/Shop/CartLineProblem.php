<?php

namespace App\Enums\Shop;

/** مشکل یک قلم سبد خرید. مقدار هر case همون کلید پیام توی lang/fa/shop.php (errors) است. */
enum CartLineProblem: string
{
    case Unavailable = 'unavailable';
    case InsufficientStock = 'insufficient_stock';
}

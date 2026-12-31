<?php

namespace App\Http\Controllers\Admin\Shop\Concerns;

use Illuminate\Http\RedirectResponse;

trait RedirectsToProduct
{
    /** بازگشت به صفحه‌ی ویرایش محصول، روی همون بخشی که کاربر توش بود (anchor) */
    private function backToProduct(int|string $productId, string $section, string $type, string $message): RedirectResponse
    {
        return redirect(route('admin.shop.products.edit', $productId) . '#' . $section)->with($type, $message);
    }
}

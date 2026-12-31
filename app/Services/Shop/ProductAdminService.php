<?php

namespace App\Services\Shop;

use App\Enums\Shop\ProductStatus;
use App\Models\Shop\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** لیست محصولات پنل ادمین: جستجو و فیلتر همگی توی کوئری دیتابیس (مثل مدیریت کاربران). */
final class ProductAdminService
{
    /**
     * @param  array{q?: string, status?: string, stock?: string, category?: int|null}  $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $search = trim((string) ($filters['q'] ?? ''));
        $status = $filters['status'] ?? '';
        $stock = $filters['stock'] ?? '';
        $category = $filters['category'] ?? null;

        return Product::query()
            ->with('mainImage')
            ->withCount('variants')
            ->when($search !== '', function (Builder $query) use ($search) {
                $needle = '%' . mb_strtolower($search) . '%';

                $query->where(function (Builder $inner) use ($needle) {
                    $inner->whereRaw('LOWER(title) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(slug) LIKE ?', [$needle]);
                });
            })
            ->when($status !== '' && ProductStatus::tryFrom((int) $status) !== null, fn (Builder $query) => $query->where('status', (int) $status))
            ->when($stock === 'in', fn (Builder $query) => $query->where('in_stock', true))
            ->when($stock === 'out', fn (Builder $query) => $query->where('in_stock', false))
            ->when($category !== null, fn (Builder $query) => $query->whereHas('categories', fn (Builder $inner) => $inner->whereKey($category)))
            ->orderByDesc('id')
            ->paginate((int) config('shop.catalog.admin_per_page'))
            ->withQueryString();
    }
}

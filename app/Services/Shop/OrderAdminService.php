<?php

namespace App\Services\Shop;

use App\Enums\Shop\OrderStatus;
use App\Enums\Shop\PaymentStatus;
use App\Enums\Shop\ReviewReason;
use App\Exceptions\Shop\ShopException;
use App\Models\Shop\Order;
use App\Models\Shop\OrderNote;
use App\Models\User;
use App\Support\Shop\Digits;
use App\Support\Shop\ListFilters;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * منطق «مدیریت سفارش‌ها» توی پنل ادمین: لیست با جستجو و فیلتر، صف بررسی، یادداشت داخلی و «بررسی انجام شد».
 * تغییر وضعیت و ثبت ارسال کار OrderStatusService ـه (این سرویس هیچ وضعیتی رو عوض نمی‌کنه).
 */
final class OrderAdminService
{
    /** مقدار فیلتر «همه‌ی سفارش‌های نیازمند بررسی» */
    public const REVIEW_ANY = 'any';

    /**
     * @param  array{q?: string, status?: string, payment?: string, review?: string}  $filters
     * @return LengthAwarePaginator<int, Order>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $search = trim((string) ($filters['q'] ?? ''));
        $status = OrderStatus::tryFrom((string) ($filters['status'] ?? ''));
        $payment = \App\Enums\Shop\OrderPaymentStatus::tryFrom((string) ($filters['payment'] ?? ''));
        $review = (string) ($filters['review'] ?? '');

        return Order::query()
            ->withSum('items as items_quantity', 'quantity')
            ->withExists(['payments as has_duplicate_payment' => fn (Builder $payments) => $payments
                ->where('status', PaymentStatus::Paid->value)
                ->whereNull('order_paid_key')])
            ->when($search !== '', fn (Builder $query) => $this->applySearch($query, $search))
            ->when($status, fn (Builder $query) => $query->where('status', $status->value))
            ->when($payment, fn (Builder $query) => $query->where('payment_status', $payment->value))
            ->when($review === self::REVIEW_ANY, fn (Builder $query) => $query->needingReview())
            ->when(ReviewReason::tryFrom($review), fn (Builder $query, ReviewReason $reason) => $query
                ->whereNull('review_resolved_at')
                ->where(fn (Builder $condition) => $reason->applyTo($condition)))
            ->latest('id')
            ->paginate((int) config('shop.catalog.admin_per_page'))
            ->withQueryString();
    }

    /** @return array{to_process: int, needs_review: int} شمارنده‌ی نشان‌های منو و داشبورد */
    public function counts(): array
    {
        return [
            'to_process' => Order::query()->toProcess()->count(),
            'needs_review' => Order::query()->needingReview()->count(),
        ];
    }

    public function addNote(Order $order, User $author, string $body): OrderNote
    {
        return $order->notes()->create([
            'user_id' => $author->getKey(),
            'body' => trim($body),
        ]);
    }

    /**
     * «بررسی انجام شد»: سفارش از صف بررسی خارج میشه (حالت‌ها خودشون پا برجان تا داده عوض نشه).
     * اگه سفارش اصلاً نیازی به بررسی نداره خطا میده تا کلیک اشتباه بی‌صدا نمونه.
     *
     * @throws ShopException
     */
    public function resolveReview(Order $order, User $actor): void
    {
        DB::transaction(function () use ($order, $actor) {
            $order = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($order->reviewReasons() === []) {
                throw ShopException::make('nothing_to_review');
            }

            $order->forceFill(['review_resolved_at' => now()])->save();

            $order->recordStatus($order->status, $order->status, $actor->getKey(), trans('shop.history.review_resolved', [], 'fa'));
        });
    }

    private function applySearch(Builder $query, string $search): void
    {
        $normalized = Digits::toEnglish($search);
        $digits = preg_replace('/\D/', '', $normalized) ?? '';
        $contains = fn (string $term) => '%' . ListFilters::escapeLike(mb_strtolower($term)) . '%';

        $query->where(function (Builder $inner) use ($search, $normalized, $digits, $contains) {
            $inner->whereRaw("LOWER(recipient_name) LIKE ? ESCAPE '!'", [$contains($search)]);

            if ($digits !== '') {
                $inner->orWhereRaw("recipient_mobile LIKE ? ESCAPE '!'", ['%' . $digits . '%']);

                // شماره‌ی سفارش فقط وقتی کل عبارت عدد باشه (با # اختیاری)
                if (preg_match('/^#?\d+$/', trim($normalized)) && strlen($digits) <= 12) {
                    $inner->orWhere('order_number', (int) $digits);
                }
            }

            $inner->orWhereRaw("LOWER(tracking_code) LIKE ? ESCAPE '!'", [$contains($normalized)]);
        });
    }
}

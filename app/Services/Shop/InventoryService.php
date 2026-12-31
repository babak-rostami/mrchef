<?php

namespace App\Services\Shop;

use App\Enums\Shop\InventoryChangeType;
use App\Enums\Shop\StockState;
use App\Exceptions\Shop\ShopException;
use App\Models\Shop\InventoryLog;
use App\Models\Shop\Order;
use App\Models\Shop\OrderItem;
use App\Models\Shop\Product;
use App\Models\Shop\Variant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * تنها محل تغییر موجودی.
 *
 *   قابل‌فروش = stock − reserved
 *   reserve()  : موقع ثبت سفارش، تعداد رو رزرو می‌کنه (stock دست نمی‌خوره)
 *   commit()   : بعد از Verify موفق، رزرو رو به کسر قطعی تبدیل می‌کنه
 *   release()  : رزرو رو آزاد می‌کنه، یا اگه قبلاً کسر شده بود موجودی رو برمی‌گردونه (لغو سفارش)
 *   adjust()   : تغییر دستی ادمین (با تاریخچه)
 *
 * همه‌ی شرط‌ها توی خود دستور UPDATE هستن («فقط اگه موجودی کافی بود»)، پس بدون وابستگی به قفل ردیف،
 * فروش هم‌زمان بیشتر از موجودی روی هر دیتابیسی غیرممکنه. شرط‌ها عمداً به‌شکل جمع نوشته شدن
 * (stock >= reserved + ?) تا ستون‌های unsigned هیچ‌وقت منفی نشن.
 * وضعیت موجودیِ هر سفارش (StockState) زیر قفل ردیف سفارش عوض میشه تا رزرو/کسر/آزادسازی تکراری ممکن نباشه.
 */
final class InventoryService
{
    public function __construct(private ProductSummaryService $summary) {}

    /** @throws ShopException اگه موجودی حتی یک قلم کافی نباشه (تراکنش بیرونی برمی‌گرده) */
    public function reserve(Order $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                $reserved = $this->stockQuery($item)
                    ->whereRaw('stock >= reserved + ?', [$item->quantity])
                    ->increment('reserved', $item->quantity);

                if ($reserved !== 1) {
                    throw ShopException::make('insufficient_stock', ['available' => $this->availableFor($item)]);
                }
            }

            $order->forceFill([
                'stock_state' => StockState::Reserved,
                'reserved_until' => now()->addMinutes($this->reservationMinutes()),
            ])->save();
        });

        $this->refreshSummaries($order);
    }

    /**
     * قبل از شروع هر پرداخت: رزرو سفارش تمدید میشه، یا اگه قبلاً آزاد شده بود دوباره گرفته میشه.
     *
     * @throws ShopException اگه رزرو آزاد شده و موجودی دیگه کافی نیست
     */
    public function renewReservation(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $locked = $this->lock($order);

            match ($locked->stock_state) {
                StockState::Reserved => $locked->forceFill([
                    'reserved_until' => now()->addMinutes($this->reservationMinutes()),
                ])->save(),
                StockState::Deducted => null,
                default => $this->reserve($locked),
            };
        });
    }

    /**
     * تبدیل رزرو به کسر قطعی بعد از پرداخت موفق. اگه رزرو قبلاً منقضی و آزاد شده بود، تا وقتی موجودی هست
     * مستقیم کسر می‌کنه. idempotent: دوباره صدا زدنش اثری نداره.
     *
     * @return bool false = موجودی برای سفارشِ پرداخت‌شده کافی نبود (هیچ تغییری اعمال نشده؛ ادمین باید پیگیری کنه)
     */
    public function commit(Order $order): bool
    {
        try {
            $committed = DB::transaction(function () use ($order) {
                $locked = $this->lock($order);

                if ($locked->stock_state === StockState::Deducted) {
                    return $locked;
                }

                $wasReserved = $locked->stock_state === StockState::Reserved;

                foreach ($locked->items as $item) {
                    if ($item->product_id === null) {
                        continue;
                    }

                    $query = $this->stockQuery($item);
                    $quantity = (int) $item->quantity;

                    $affected = $wasReserved
                        ? $query->whereRaw('reserved >= ? and stock >= ?', [$quantity, $quantity])
                            ->update([
                                'stock' => DB::raw('stock - ' . $quantity),
                                'reserved' => DB::raw('reserved - ' . $quantity),
                            ])
                        : $query->whereRaw('stock >= reserved + ?', [$quantity])
                            ->decrement('stock', $quantity);

                    if ($affected !== 1) {
                        throw ShopException::make('insufficient_stock', ['available' => $this->availableFor($item)]);
                    }

                    $this->log($item, InventoryChangeType::OrderPaid, -$quantity, null, $locked->getKey());
                    Product::query()->whereKey($item->product_id)->increment('sales_count', $quantity);
                }

                $locked->forceFill(['stock_state' => StockState::Deducted, 'reserved_until' => null])->save();

                return $locked;
            });
        } catch (ShopException) {
            return false;
        }

        $this->refreshSummaries($committed);

        return true;
    }

    /** رزرو یا کسرِ این سفارش رو برمی‌گردونه (لغو سفارش، انقضای رزرو). idempotent. */
    public function release(Order $order, ?int $actorId = null): void
    {
        $released = DB::transaction(function () use ($order, $actorId) {
            $locked = $this->lock($order);

            if (! in_array($locked->stock_state, [StockState::Reserved, StockState::Deducted], true)) {
                return null;
            }

            foreach ($locked->items as $item) {
                if ($item->product_id === null) {
                    continue;
                }

                $quantity = (int) $item->quantity;

                if ($locked->stock_state === StockState::Reserved) {
                    $this->stockQuery($item)->where('reserved', '>=', $quantity)->decrement('reserved', $quantity);

                    continue;
                }

                $this->stockQuery($item)->increment('stock', $quantity);
                $this->log($item, InventoryChangeType::OrderCancelled, $quantity, $actorId, $locked->getKey());
            }

            $locked->forceFill(['stock_state' => StockState::Released, 'reserved_until' => null])->save();

            return $locked;
        });

        if ($released !== null) {
            $this->refreshSummaries($released);
        }
    }

    /**
     * تغییر دستیِ موجودی توسط ادمین به مقدار مطلق (با ثبت تاریخچه).
     *
     * @throws ShopException اگه مقدار از تعداد رزروشده کمتر باشه
     */
    public function adjust(Product|Variant $stockable, int $newStock, ?int $actorId = null, ?string $note = null): void
    {
        DB::transaction(function () use ($stockable, $newStock, $actorId, $note) {
            $locked = $stockable::query()->whereKey($stockable->getKey())->lockForUpdate()->firstOrFail();

            if ($newStock < $locked->reserved) {
                throw ShopException::make('stock_below_reserved', ['reserved' => $locked->reserved]);
            }

            $change = $newStock - $locked->stock;

            if ($change === 0) {
                return;
            }

            $locked->forceFill(['stock' => $newStock])->save();

            InventoryLog::query()->create([
                'product_id' => $locked instanceof Variant ? $locked->product_id : $locked->getKey(),
                'variant_id' => $locked instanceof Variant ? $locked->getKey() : null,
                'user_id' => $actorId,
                'type' => InventoryChangeType::Adjustment,
                'quantity_change' => $change,
                'stock_after' => $newStock,
                'note' => $note,
            ]);
        });

        $this->summary->refresh($stockable instanceof Variant ? $stockable->product_id : $stockable->getKey());
    }

    // ───────────── داخلی ─────────────

    private function reservationMinutes(): int
    {
        return (int) config('shop.checkout.reservation_minutes');
    }

    private function lock(Order $order): Order
    {
        return Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
    }

    /** ردیفِ موجودیِ یک قلم سفارش: تنوع اگه داشت، وگرنه خودِ محصول */
    private function stockQuery(OrderItem $item): Builder
    {
        return $item->variant_id !== null
            ? Variant::query()->whereKey($item->variant_id)
            : Product::query()->whereKey($item->product_id);
    }

    private function availableFor(OrderItem $item): int
    {
        $row = $this->stockQuery($item)->first(['stock', 'reserved']);

        return $row === null ? 0 : max(0, (int) $row->stock - (int) $row->reserved);
    }

    private function log(OrderItem $item, InventoryChangeType $type, int $change, ?int $actorId, int $orderId): void
    {
        InventoryLog::query()->create([
            'product_id' => $item->product_id,
            'variant_id' => $item->variant_id,
            'order_id' => $orderId,
            'user_id' => $actorId,
            'type' => $type,
            'quantity_change' => $change,
            'stock_after' => (int) $this->stockQuery($item)->value('stock'),
        ]);
    }

    private function refreshSummaries(Order $order): void
    {
        $order->items->pluck('product_id')->filter()->unique()
            ->each(fn ($productId) => $this->summary->refresh((int) $productId));
    }
}

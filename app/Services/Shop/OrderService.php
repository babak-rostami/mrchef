<?php

namespace App\Services\Shop;

use App\DTOs\Shop\CartLineData;
use App\DTOs\Shop\CartSummaryData;
use App\DTOs\Shop\CheckoutData;
use App\DTOs\Shop\OrderTotalsData;
use App\DTOs\Shop\SelectedOptionData;
use App\Enums\Shop\OrderStatus;
use App\Enums\Shop\ShopSettingKey;
use App\Events\Shop\OrderPlaced;
use App\Exceptions\Shop\ShopException;
use App\Models\Shop\Cart;
use App\Models\Shop\Order;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * ثبت سفارش از روی سبد خرید. همه‌چیز (snapshot قیمت‌ها و اطلاعات گیرنده، رزرو موجودی، تاریخچه، خالی‌کردن سبد)
 * توی یک تراکنشه؛ پس یا سفارش کامل ثبت میشه یا هیچ‌چیز.
 *
 * بعد از ثبت، سبد خالی میشه و موجودی تا پایان مهلت رزرو برای مشتری نگه داشته میشه؛ اگه پرداخت ناموفق بود،
 * مشتری از همون سفارش دوباره پرداخت می‌کنه (نه از سبد).
 */
final class OrderService
{
    public function __construct(
        private CartService $cart,
        private PricingService $pricing,
        private InventoryService $inventory,
        private ShopSettings $settings,
    ) {}

    /**
     * @throws ShopException فروشگاه غیرفعال، سبد خالی، یا قلمی که دیگه قابل خرید نیست
     */
    public function place(User $user, Cart $cart, CheckoutData $data): Order
    {
        if (! $this->settings->bool(ShopSettingKey::ShopEnabled)) {
            throw ShopException::make('shop_disabled');
        }

        // ارسال دوباره‌ی همون فرم (دابل‌کلیک، رفرش): همون سفارش قبلی برگردونده میشه
        if ($existing = $this->findByToken($user, $data->checkoutToken)) {
            return $existing;
        }

        try {
            $order = DB::transaction(fn () => $this->create($user, $cart, $data));
        } catch (UniqueConstraintViolationException $e) {
            // دو درخواست هم‌زمان با یک توکن؛ unique دیتابیس دومی رو رد کرده
            return $this->findByToken($user, $data->checkoutToken) ?? throw $e;
        }

        OrderPlaced::dispatch($order);

        return $order;
    }

    private function create(User $user, Cart $cart, CheckoutData $data): Order
    {
        if ((int) $cart->user_id !== (int) $user->getKey()) {
            throw ShopException::make('empty_cart');
        }

        $summary = $this->cart->summary($cart);

        if ($summary->isEmpty()) {
            throw ShopException::make('empty_cart');
        }

        if ($summary->hasProblems()) {
            throw ShopException::make('cart_has_problems');
        }

        $totals = $this->pricing->totals($summary);

        $order = $this->createOrderRow($user, $data, $totals);
        $this->createItems($order, $summary);

        // رزرو موجودی؛ اگه حتی یک قلم کافی نباشه ShopException و کل تراکنش برمی‌گرده
        $this->inventory->reserve($order->load('items'));

        $order->recordStatus(null, OrderStatus::Pending, $user->getKey());
        $this->cart->clear($cart);

        return $order;
    }

    private function createOrderRow(User $user, CheckoutData $data, OrderTotalsData $totals): Order
    {
        $order = new Order();
        $order->fill([
            'user_id' => $user->getKey(),
            'checkout_token' => $data->checkoutToken,
            'recipient_name' => $data->recipientName,
            'recipient_mobile' => $data->recipientMobile,
            'address' => $data->address,
            'postal_code' => $data->postalCode,
            'customer_note' => $data->customerNote,
            'subtotal' => $totals->subtotal,
            'discount_total' => $totals->discountTotal,
            'shipping_cost' => $totals->shippingCost,
            'total' => $totals->total(),
        ]);
        $order->save();

        $order->forceFill(['order_number' => (int) config('shop.order.number_offset') + $order->getKey()])->save();

        return $order;
    }

    private function createItems(Order $order, CartSummaryData $summary): void
    {
        foreach ($summary->lines as $line) {
            /** @var CartLineData $line */
            $order->items()->create([
                'product_id' => $line->productId,
                'variant_id' => $line->variantId,
                'product_title' => $line->productTitle,
                'variant_title' => $line->variantTitle,
                'variant_values' => $line->options === []
                    ? null
                    : array_map(fn (SelectedOptionData $option) => $option->toArray(), $line->options),
                'sku' => $line->sku,
                'image' => $line->imagePath,
                'unit_regular_price' => $line->unitRegularPrice,
                'unit_price' => $line->unitPrice,
                'quantity' => $line->quantity,
                'line_total' => $line->lineTotal(),
            ]);
        }
    }

    /** سفارشی که قبلاً با همین توکن فرم ثبت شده (برای ارسال دوباره‌ی فرم). */
    public function findByToken(User $user, string $token): ?Order
    {
        return Order::query()
            ->where('user_id', $user->getKey())
            ->where('checkout_token', $token)
            ->first();
    }
}

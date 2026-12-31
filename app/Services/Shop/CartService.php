<?php

namespace App\Services\Shop;

use App\DTOs\Shop\CartLineData;
use App\DTOs\Shop\CartSummaryData;
use App\Enums\Shop\CartLineProblem;
use App\Enums\Shop\ProductStatus;
use App\Exceptions\Shop\ShopException;
use App\Models\Shop\Cart;
use App\Models\Shop\CartItem;
use App\Models\Shop\Product;
use App\Models\Shop\Variant;
use App\Models\User;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * سبد خرید مهمان (توکن کوکی) و کاربر لاگین‌شده. قیمت و موجودی هیچ‌وقت توی سبد ذخیره نمیشن؛
 * هر بار از دیتابیس خونده میشن، پس مرورگر نمی‌تونه قیمت رو دستکاری کنه.
 */
final class CartService
{
    private const GUEST_TOKEN_LENGTH = 40;

    public function __construct(private PricingService $pricing) {}

    /** سبد کاربر لاگین‌شده یا سبد مهمان (از کوکی). با $create=true اگه نبود ساخته میشه. */
    public function current(bool $create = false): ?Cart
    {
        $user = auth()->user();

        if ($user !== null) {
            return $create
                ? Cart::query()->createOrFirst(['user_id' => $user->getKey()])
                : Cart::query()->where('user_id', $user->getKey())->first();
        }

        $token = $this->guestToken();
        $cart = $token !== null
            ? Cart::query()->where('token', $token)->whereNull('user_id')->first()
            : null;

        if ($cart !== null || ! $create) {
            return $cart;
        }

        $cart = Cart::query()->create(['token' => Str::random(self::GUEST_TOKEN_LENGTH)]);

        Cookie::queue(cookie(
            config('shop.cart.cookie'),
            $cart->token,
            (int) config('shop.cart.lifetime_days') * 24 * 60
        ));

        return $cart;
    }

    /**
     * افزودن به سبد. اگه همین ترکیب از قبل توی سبد بود، تعدادها جمع میشن.
     *
     * @throws ShopException
     */
    public function add(int $productId, ?int $variantId, int $quantity): CartItem
    {
        $product = Product::query()->with('mainImage')->find($productId);
        $variant = $variantId !== null
            ? Variant::query()->with(['image', 'optionValues.attribute'])->find($variantId)
            : null;

        if ($product === null) {
            throw ShopException::make('unavailable');
        }

        if ($product->has_variants && $variantId === null) {
            throw ShopException::make('variant_required');
        }

        if ($variantId !== null && ($variant === null || (int) $variant->product_id !== (int) $product->getKey())) {
            throw ShopException::make('variant_invalid');
        }

        return DB::transaction(function () use ($product, $variant, $productId, $variantId, $quantity) {
            $cart = $this->current(create: true);
            $item = $cart->items()->where('line_key', CartItem::lineKey($productId, $variantId))->lockForUpdate()->first();

            $newQuantity = ($item?->quantity ?? 0) + $quantity;
            $this->assertCanHold($product, $variant, $newQuantity);

            if ($item !== null) {
                $item->update(['quantity' => $newQuantity]);

                return $item;
            }

            return $cart->items()->create([
                'product_id' => $productId,
                'variant_id' => $variantId,
                'line_key' => CartItem::lineKey($productId, $variantId),
                'quantity' => $newQuantity,
            ]);
        });
    }

    /**
     * تغییر تعداد یک قلم. تعداد صفر یعنی حذف.
     *
     * @throws ShopException
     */
    public function updateQuantity(int $itemId, int $quantity): void
    {
        $item = $this->current()?->items()
            ->with(['product.mainImage', 'variant.image', 'variant.optionValues.attribute'])
            ->find($itemId);

        if ($item === null) {
            throw ShopException::make('unavailable');
        }

        if ($quantity <= 0) {
            $item->delete();

            return;
        }

        $this->assertCanHold($item->product, $item->variant, $quantity);
        $item->update(['quantity' => $quantity]);
    }

    public function remove(int $itemId): void
    {
        $this->current()?->items()->whereKey($itemId)->delete();
    }

    public function clear(Cart $cart): void
    {
        $cart->items()->delete();
    }

    /** وضعیت لحظه‌ای سبد با قیمت و موجودی واقعی هر قلم. */
    public function summary(?Cart $cart = null): CartSummaryData
    {
        $cart ??= $this->current();

        if ($cart === null) {
            return new CartSummaryData([]);
        }

        $items = $cart->items()
            ->with(['product.mainImage', 'variant.image', 'variant.optionValues.attribute'])
            ->orderBy('id')
            ->get();

        return new CartSummaryData(
            $items->map(fn (CartItem $item) => $this->lineFor($item->product, $item->variant, $item->quantity, $item->getKey()))
                ->values()
                ->all()
        );
    }

    /** بعد از لاگین/ثبت‌نام: سبد مهمان (با توکن کوکی) توی سبد کاربر ادغام و حذف میشه. */
    public function mergeGuestCartInto(User $user, ?string $token): void
    {
        if ($token === null || $token === '') {
            return;
        }

        DB::transaction(function () use ($user, $token) {
            $guest = Cart::query()->where('token', $token)->whereNull('user_id')->lockForUpdate()->first();

            if ($guest === null) {
                return;
            }

            $userCart = Cart::query()->createOrFirst(['user_id' => $user->getKey()]);
            $max = (int) config('shop.cart.max_line_quantity');

            foreach ($guest->items as $item) {
                $existing = $userCart->items()->where('line_key', $item->line_key)->first();

                if ($existing !== null) {
                    $existing->update(['quantity' => min($existing->quantity + $item->quantity, $max)]);
                } else {
                    $item->update(['cart_id' => $userCart->getKey()]);
                }
            }

            $guest->delete();
        });
    }

    // ───────────── داخلی ─────────────

    /**
     * تنها محل قوانین «قابل‌خرید بودن» و موجودی یک قلم؛ هم نمایش سبد، هم افزودن، هم ثبت سفارش ازش استفاده می‌کنن.
     */
    private function lineFor(Product $product, ?Variant $variant, int $quantity, ?int $cartItemId = null): CartLineData
    {
        $usesVariants = $product->has_variants;
        $source = $usesVariants ? $variant : $product;

        $unavailable = $product->status !== ProductStatus::Published
            || $source === null
            || $source->price === null
            || ($usesVariants && (! $variant->is_active || (int) $variant->product_id !== (int) $product->getKey()))
            || (! $usesVariants && $variant !== null);

        $regular = (int) ($source?->price ?? 0);
        $final = $regular > 0
            ? $this->pricing->finalPrice($regular, $source->sale_price !== null ? (int) $source->sale_price : null)
            : 0;

        $available = $unavailable ? 0 : max(0, (int) $source->stock - (int) $source->reserved);

        $problem = match (true) {
            $unavailable => CartLineProblem::Unavailable,
            $quantity > $available => CartLineProblem::InsufficientStock,
            default => null,
        };

        $image = $variant?->image ?? $product->mainImage;

        return new CartLineData(
            cartItemId: $cartItemId,
            productId: (int) $product->getKey(),
            variantId: $variant?->getKey(),
            productTitle: $product->title,
            productSlug: $product->slug,
            variantTitle: $variant?->title,
            options: $variant?->options() ?? [],
            sku: $source?->sku ?? null,
            imagePath: $image?->image,
            thumbUrl: $image?->thumb_url ?? $product->thumb_url,
            unitRegularPrice: $regular,
            unitPrice: $final,
            quantity: $quantity,
            availableStock: $available,
            problem: $problem,
        );
    }

    /** @throws ShopException */
    private function assertCanHold(Product $product, ?Variant $variant, int $quantity): void
    {
        $max = (int) config('shop.cart.max_line_quantity');

        if ($quantity > $max) {
            throw ShopException::make('max_quantity', ['max' => $max]);
        }

        $line = $this->lineFor($product, $variant, $quantity);

        if ($line->problem !== null) {
            throw ShopException::make($line->problem->value, ['available' => $line->availableStock]);
        }
    }

    private function guestToken(): ?string
    {
        $token = request()->cookie(config('shop.cart.cookie'));

        return is_string($token) && strlen($token) === self::GUEST_TOKEN_LENGTH ? $token : null;
    }
}

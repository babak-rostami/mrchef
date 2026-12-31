<?php

namespace App\DTOs\Shop;

use App\Enums\Shop\CartLineProblem;

/**
 * یک قلم خرید با قیمت و موجودیِ «همین الا» از دیتابیس. هم سبد خرید نشونش میده، هم OrderService ازش
 * آیتم سفارش (snapshot) می‌سازه؛ پس قیمت و تخفیف فقط یک بار (CartService::lineFor) محاسبه میشه.
 */
final readonly class CartLineData
{
    /** @param list<SelectedOptionData> $options */
    public function __construct(
        public ?int $cartItemId,
        public int $productId,
        public ?int $variantId,
        public string $productTitle,
        public string $productSlug,
        public ?string $variantTitle,
        public array $options,
        public ?string $sku,
        public ?string $imagePath,
        public string $thumbUrl,
        public int $unitRegularPrice,
        public int $unitPrice,
        public int $quantity,
        public int $availableStock,
        public ?CartLineProblem $problem = null,
    ) {}

    public function lineTotal(): int
    {
        return $this->unitPrice * $this->quantity;
    }

    public function lineRegularTotal(): int
    {
        return $this->unitRegularPrice * $this->quantity;
    }

    public function lineDiscount(): int
    {
        return $this->lineRegularTotal() - $this->lineTotal();
    }

    public function isPurchasable(): bool
    {
        return $this->problem === null;
    }

    public function problemMessage(): ?string
    {
        return $this->problem === null
            ? null
            : trans("shop.errors.{$this->problem->value}", ['available' => $this->availableStock], 'fa');
    }
}

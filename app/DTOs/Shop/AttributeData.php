<?php

namespace App\DTOs\Shop;

use App\Enums\Shop\AttributeType;

final readonly class AttributeData
{
    public function __construct(
        public string $name,
        public string $slug,
        public AttributeType $type,
        public int $sortOrder,
    ) {}
}

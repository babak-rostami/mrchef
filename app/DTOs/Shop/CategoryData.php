<?php

namespace App\DTOs\Shop;

final readonly class CategoryData
{
    public function __construct(
        public string $name,
        public string $slug,
        public string $title,
        public ?string $description,
        public ?string $body,
        public ?int $parentId,
        public int $status,
        public int $priority,
    ) {}
}

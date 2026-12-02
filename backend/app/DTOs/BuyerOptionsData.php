<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class BuyerOptionsData
{
    public function __construct(
        public ?string $search = null,
        public ?int $selectedId = null,
        public int $limit = 50,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class OrganizationTopPartyData
{
    public function __construct(
        public int $id,
        public ?string $name,
        public int $lotsCount,
        public float $totalValue,
    ) {}
}

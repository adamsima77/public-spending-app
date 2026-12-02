<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class OrganizationSupplierTimelineItemData
{
    public function __construct(
        public int $year,
        public int $wonLotsCount,
        public float $wonValue,
    ) {}
}

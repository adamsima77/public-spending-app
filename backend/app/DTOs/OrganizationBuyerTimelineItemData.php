<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class OrganizationBuyerTimelineItemData
{
    public function __construct(
        public int $year,
        public int $proceduresCount,
        public float $estimatedValue,
        public float $awardedValue,
    ) {}
}

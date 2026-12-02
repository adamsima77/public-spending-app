<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class OrganizationBidderSummaryData
{
    public function __construct(
        public int $tendersCount,
        public int $lotsBidOn,
    ) {}
}

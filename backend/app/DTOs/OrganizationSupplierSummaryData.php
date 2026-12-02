<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class OrganizationSupplierSummaryData
{
    public function __construct(
        public int $wonLotsCount,
        public float $totalWonValueEur,
    ) {}
}

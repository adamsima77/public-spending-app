<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class OrganizationBuyerSummaryData
{
    public function __construct(
        public int $proceduresCount,
        public int $awardedProceduresCount,
        public float $totalEstimatedValueEur,
        public float $totalActualValueEur,
    ) {}
}

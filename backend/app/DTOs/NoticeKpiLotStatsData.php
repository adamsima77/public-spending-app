<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class NoticeKpiLotStatsData
{
    public function __construct(
        public int $lots,
        public float $totalValue,
        public int $withOutcome,
        public int $awarded,
        public int $euKnown,
        public int $euFunded,
    ) {}
}

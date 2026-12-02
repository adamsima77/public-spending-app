<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class NoticeKpiCompetitionData
{
    public function __construct(
        public int $lots,
        public float $averageBids,
        public float $medianBids,
        public int $singleBidLots,
    ) {}
}

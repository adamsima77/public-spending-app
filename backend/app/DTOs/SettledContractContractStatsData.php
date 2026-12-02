<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class SettledContractContractStatsData
{
    public function __construct(
        public int $total,
        public int $last30,
        public int $previous30,
        public ?float $changePct,
        public ?string $latestConclusion,
    ) {}
}

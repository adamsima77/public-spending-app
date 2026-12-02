<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class SettledContractCoverageData
{
    public function __construct(
        public int $withUrl,
        public float $withUrlPct,
        public int $withTenders,
        public float $withTendersPct,
        public int $withTenderRefs,
    ) {}
}

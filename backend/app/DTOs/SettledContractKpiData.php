<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class SettledContractKpiData
{
    /**
     * @param array<int, SettledContractMonthlyData> $monthly
     */
    public function __construct(
        public SettledContractContractStatsData $contracts,
        public SettledContractCoverageData $coverage,
        public SettledContractReachData $reach,
        public array $monthly,
    ) {}
}

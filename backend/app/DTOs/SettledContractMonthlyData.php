<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class SettledContractMonthlyData
{
    public function __construct(
        public string $month,
        public int $total,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class SettledContractKpiFilters
{
    public function __construct(public ?int $buyerId = null) {}
}

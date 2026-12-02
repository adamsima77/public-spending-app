<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class SettledContractDetailData
{
    public function __construct(public int $settledContractId) {}
}

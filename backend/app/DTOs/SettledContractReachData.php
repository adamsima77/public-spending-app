<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class SettledContractReachData
{
    public function __construct(
        public int $notices,
        public int $buyers,
    ) {}
}

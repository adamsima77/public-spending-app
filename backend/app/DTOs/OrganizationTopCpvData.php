<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Models\CpvCode;

final readonly class OrganizationTopCpvData
{
    public function __construct(
        public string $code,
        public ?CpvCode $cpv,
        public int $lotsCount,
    ) {}
}

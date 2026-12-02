<?php

declare(strict_types=1);

namespace App\DTOs;

use Illuminate\Support\Collection;

final readonly class OrganizationBuyerStatsData
{
    /**
     * @param Collection<int, OrganizationTopPartyData> $topSuppliers
     * @param Collection<int, OrganizationTopCpvData> $topCpv
     */
    public function __construct(
        public Collection $topSuppliers,
        public Collection $topCpv,
    ) {}
}

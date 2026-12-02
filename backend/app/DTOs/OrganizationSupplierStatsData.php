<?php

declare(strict_types=1);

namespace App\DTOs;

use Illuminate\Support\Collection;

final readonly class OrganizationSupplierStatsData
{
    /**
     * @param Collection<int, OrganizationTopPartyData> $topBuyers
     * @param Collection<int, OrganizationTopCpvData> $topCpv
     */
    public function __construct(
        public Collection $topBuyers,
        public Collection $topCpv,
    ) {}
}

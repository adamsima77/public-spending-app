<?php

declare(strict_types=1);

namespace App\DTOs;

use Illuminate\Support\Collection;

final readonly class OrganizationTimelineData
{
    /**
     * @param Collection<int, OrganizationBuyerTimelineItemData> $asBuyer
     * @param Collection<int, OrganizationSupplierTimelineItemData> $asSupplier
     */
    public function __construct(
        public Collection $asBuyer,
        public Collection $asSupplier,
    ) {}
}

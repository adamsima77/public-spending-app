<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Models\Organization;

final readonly class OrganizationSummaryData
{
    public function __construct(
        public Organization $organization,
        public OrganizationRolesData $roles,
        public OrganizationBuyerSummaryData $buyer,
        public OrganizationSupplierSummaryData $supplier,
        public OrganizationBidderSummaryData $bidder,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class OrganizationKpisData
{
    public function __construct(
        public int $totalOrganizations,
        public int $buyers,
        public int $suppliers,
        public int $countries,
        public ?float $smeSuppliersPct,
    ) {}
}

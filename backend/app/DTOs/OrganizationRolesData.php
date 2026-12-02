<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class OrganizationRolesData
{
    public function __construct(
        public bool $buyer,
        public bool $supplier,
        public bool $bidder,
    ) {}
}

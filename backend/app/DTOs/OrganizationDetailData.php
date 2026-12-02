<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Models\Organization;

final readonly class OrganizationDetailData
{
    public function __construct(
        public Organization $organization,
        public int $perPage = 25,
        public int $page = 1,
        public string $role = 'buyer',
    ) {}
}

<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class OrganizationDetailData
{
    public function __construct(
        public int $organizationId,
        public int $perPage = 25,
        public int $page = 1,
        public string $role = 'buyer',
    ) {}
}

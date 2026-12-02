<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class OrganizationFilters
{
    /**
     * @param list<string>|null $companySizes
     * @param list<string>|null $countries
     * @param list<string>|null $roles
     */
    public function __construct(
        public PaginationData $pagination,
        public ?string $search = null,
        public ?string $nutsCode = null,
        public ?array $companySizes = null,
        public ?bool $withoutCompanySize = null,
        public ?array $countries = null,
        public ?array $roles = null,
        public string $sort = 'name',
        public string $direction = 'asc',
    ) {}
}

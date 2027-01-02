<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class OrganizationFilters
{
    /**
     * @param list<string>|null $companySizes
     * @param list<string>|null $countries
     * @param list<string>|null $roles
     * @param list<string>|null $contractTypes
     */
    public function __construct(
        public PaginationData $pagination,
        public ?string $search = null,
        public ?array $companySizes = null,
        public ?bool $withoutCompanySize = null,
        public ?array $countries = null,
        public ?array $roles = null,
        public ?string $nuts = null,
        public ?string $cpv = null,
        public ?array $contractTypes = null,
        public ?int $buyerId = null,
        public ?int $supplierId = null,
        public ?float $valueFrom = null,
        public ?float $valueTo = null,
        public ?int $winsFrom = null,
        public ?int $winsTo = null,
        public ?bool $singleBid = null,
        public string $sort = 'name',
        public string $direction = 'asc',
    ) {}
}

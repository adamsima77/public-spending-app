<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class SettledContractFilters
{
    /**
     * @param list<string>|null $contractTypes
     * @param list<string>|null $procedureTypes
     */
    public function __construct(
        public PaginationData $pagination,
        public ?string $search = null,
        public ?string $noticeId = null,
        public ?int $procedureId = null,
        public ?int $buyerId = null,
        public ?string $conclusionFrom = null,
        public ?string $conclusionTo = null,
        public ?bool $hasUrl = null,
        public ?bool $hasTenders = null,
        public ?bool $onlyCurrent = null,
        public ?int $supplierId = null,
        public ?array $contractTypes = null,
        public ?array $procedureTypes = null,
        public ?string $cpv = null,
        public ?string $nuts = null,
        public ?float $valueFrom = null,
        public ?float $valueTo = null,
        public ?bool $singleBid = null,
        public string $sort = 'conclusion_date',
        public string $direction = 'desc',
    ) {}
}

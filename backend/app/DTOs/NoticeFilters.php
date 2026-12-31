<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class NoticeFilters
{
    /**
     * @param list<string>|null $noticeTypes
     * @param list<string>|null $formTypes
     * @param list<string>|null $contractTypes
     * @param list<string>|null $procedureTypes
     */
    public function __construct(
        public PaginationData $pagination,
        public ?string $search = null,
        public ?array $noticeTypes = null,
        public ?array $formTypes = null,
        public ?int $procedureId = null,
        public ?bool $isLatest = null,
        public ?string $publishedFrom = null,
        public ?string $publishedTo = null,
        public string $sort = 'created_at',
        public string $direction = 'desc',
        public ?string $cpv = null,
        public ?string $nuts = null,
        public ?array $contractTypes = null,
        public ?array $procedureTypes = null,
        public ?float $valueFrom = null,
        public ?float $valueTo = null,
        public ?int $buyerId = null,
        public ?int $supplierId = null,
        public ?bool $euFunded = null,
        public ?bool $singleBid = null,
        public ?bool $hasContract = null,
    ) {}
}

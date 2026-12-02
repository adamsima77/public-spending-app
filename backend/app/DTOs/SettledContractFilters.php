<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class SettledContractFilters
{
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
        public string $sort = 'conclusion_date',
        public string $direction = 'desc',
    ) {}
}

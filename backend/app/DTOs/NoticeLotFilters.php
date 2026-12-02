<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class NoticeLotFilters
{
    public function __construct(
        public PaginationData $pagination,
        public ?string $search = null,
        public ?int $procedureId = null,
        public ?string $mainCpv = null,
        public ?string $nutsCode = null,
        public ?bool $euFunded = null,
    ) {}
}

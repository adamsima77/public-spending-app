<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class ProcedureFilters
{
    public function __construct(
        public PaginationData $pagination,
        public ?string $procedureType = null,
        public ?int $buyerId = null,
        public ?string $mainCpv = null,
        public ?string $nutsCode = null,
        public ?string $search = null,
    ) {}
}

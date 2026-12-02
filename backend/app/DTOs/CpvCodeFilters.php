<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class CpvCodeFilters
{
    public function __construct(
        public PaginationData $pagination,
        public ?string $search = null,
        public ?int $level = null,
        public ?string $parentCode = null,
    ) {}
}

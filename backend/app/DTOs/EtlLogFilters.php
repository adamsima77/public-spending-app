<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class EtlLogFilters
{
    public function __construct(
        public PaginationData $pagination,
        public ?int $fileId = null,
        public ?string $level = null,
        public ?string $search = null,
        public ?string $createdFrom = null,
        public ?string $createdTo = null,
    ) {}
}

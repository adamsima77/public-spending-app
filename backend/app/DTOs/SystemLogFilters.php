<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class SystemLogFilters
{
    public function __construct(
        public PaginationData $pagination,
        public ?string $type = null,
        public ?string $event = null,
        public ?string $method = null,
        public ?int $userId = null,
        public ?string $createdFrom = null,
        public ?string $createdTo = null,
    ) {}
}

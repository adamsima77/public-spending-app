<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class DownloadedFileFilters
{
    public function __construct(
        public PaginationData $pagination,
        public ?int $statusId = null,
        public ?string $format = null,
        public ?string $search = null,
    ) {}
}

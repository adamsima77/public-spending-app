<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class NoticeFilters
{
    /**
     * @param list<string>|null $noticeTypes
     * @param list<string>|null $formTypes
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
    ) {}
}

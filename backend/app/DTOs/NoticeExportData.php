<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Models\Notice;
use Illuminate\Support\Collection;

final readonly class NoticeExportData
{
    /** @param Collection<int, NoticeLotExportData> $lots */
    public function __construct(
        public Notice $notice,
        public Collection $lots,
    ) {}
}

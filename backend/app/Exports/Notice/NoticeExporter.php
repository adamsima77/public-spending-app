<?php

declare(strict_types=1);

namespace App\Exports\Notice;

use App\DTOs\NoticeExportData;

interface NoticeExporter
{
    public function render(NoticeExportData $data): string;
}

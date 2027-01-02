<?php

declare(strict_types=1);

namespace App\Exports\Notice;

use App\DTOs\NoticeExportData;
use Barryvdh\DomPDF\Facade\Pdf;

class NoticePdfExport implements NoticeExporter
{
    public function render(NoticeExportData $data): string
    {
        return Pdf::loadView('exports.notice', ['data' => $data])
            ->setPaper('a4')
            ->setOption('isFontSubsettingEnabled', true)
            ->output();
    }
}

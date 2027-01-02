<?php

declare(strict_types=1);

namespace App\Exports\Definitions;

use App\Enums\ExportFormat;
use App\Exports\Notice\NoticeCsvExport;
use App\Exports\Notice\NoticePdfExport;
use App\Models\Notice;
use App\Services\NoticeExportDataBuilder;

class NoticeExportDefinition implements ExportDefinition
{
    public function __construct(
        private readonly NoticeExportDataBuilder $builder,
        private readonly NoticePdfExport $pdf,
        private readonly NoticeCsvExport $csv,
    ) {}

    public function formats(): array
    {
        return [ExportFormat::Pdf, ExportFormat::Csv];
    }

    public function render(array $params, ExportFormat $format): string
    {
        $data = $this->builder->build(Notice::findOrFail($params['id']));

        return match ($format) {
            ExportFormat::Pdf => $this->pdf->render($data),
            ExportFormat::Csv => $this->csv->render($data),
        };
    }

    public function fileName(array $params, ExportFormat $format): string
    {
        return "oznamenie-{$params['id']}.{$format->value}";
    }
}

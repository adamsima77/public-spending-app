<?php

declare(strict_types=1);

namespace App\Exports\Definitions;

use App\Enums\ExportFormat;

interface ExportDefinition
{
    /** @return list<ExportFormat> */
    public function formats(): array;

    public function render(array $params, ExportFormat $format): string;

    public function fileName(array $params, ExportFormat $format): string;
}

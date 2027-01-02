<?php

declare(strict_types=1);

namespace App\Enums;

use App\Exports\Definitions\ExportDefinition;
use App\Exports\Definitions\NoticeExportDefinition;

enum ExportType: string
{
    case Notice = 'notice';

    public function definition(): ExportDefinition
    {
        return app(match ($this) {
            self::Notice => NoticeExportDefinition::class,
        });
    }
}

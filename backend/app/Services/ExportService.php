<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ExportFormat;
use App\Enums\ExportStatus;
use App\Enums\ExportType;
use App\Jobs\GenerateExport;
use App\Models\Export;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

class ExportService
{
    public function request(ExportType $type, ExportFormat $format, array $params): Export
    {
        if (! in_array($format, $type->definition()->formats(), true)) {
            throw new InvalidArgumentException("Export {$type->value} nepodporuje formát {$format->value}.");
        }

        $export = Export::create([
            'type' => $type,
            'format' => $format,
            'params' => $params,
            'status' => ExportStatus::Pending,
        ]);

        GenerateExport::dispatch($export)->afterCommit();

        return $export;
    }

    public function generate(Export $export): void
    {
        $export->update(['status' => ExportStatus::Processing]);

        $content = $export->type->definition()->render($export->params, $export->format);
        $path = "exports/{$export->id}.{$export->format->value}";

        if (! Storage::disk('local')->put($path, $content)) {
            throw new RuntimeException("Export {$export->id} sa nepodarilo uložiť.");
        }

        $export->update(['status' => ExportStatus::Done, 'path' => $path]);
    }
}

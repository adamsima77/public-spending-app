<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\ExportStatus;
use App\Models\Export;
use App\Services\ExportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateExport implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 60;

    public function __construct(public Export $export) {}

    public function handle(ExportService $service): void
    {
        $service->generate($this->export);
    }

    public function failed(?Throwable $e): void
    {
        $this->export->update(['status' => ExportStatus::Failed]);
    }
}

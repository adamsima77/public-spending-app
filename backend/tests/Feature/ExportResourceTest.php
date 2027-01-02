<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ExportFormat;
use App\Enums\ExportStatus;
use App\Enums\ExportType;
use App\Models\Export;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_completed_export_includes_its_download_url(): void
    {
        $export = Export::query()->create([
            'type' => ExportType::Notice,
            'format' => ExportFormat::Pdf,
            'params' => ['id' => 1],
            'status' => ExportStatus::Done,
            'path' => 'exports/test.pdf',
        ]);

        $this->getJson("/api/v1/exports/{$export->id}")
            ->assertOk()
            ->assertJsonPath('data.download_url', route('v1.exports.download', $export));
    }
}

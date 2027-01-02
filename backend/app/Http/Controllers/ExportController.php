<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ExportStatus;
use App\Http\Resources\ExportResource;
use App\Models\Export;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function show(Export $export): ExportResource
    {
        return ExportResource::make($export);
    }

    public function download(Export $export): StreamedResponse
    {
        abort_unless($export->status === ExportStatus::Done && Storage::disk('local')->exists($export->path), 404);

        return Storage::disk('local')->download($export->path, $export->fileName());
    }
}

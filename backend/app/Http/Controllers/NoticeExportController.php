<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ExportFormat;
use App\Enums\ExportType;
use App\Http\Requests\StoreNoticeExportRequest;
use App\Http\Resources\ExportResource;
use App\Models\Notice;
use App\Services\ExportService;
use Illuminate\Http\JsonResponse;

class NoticeExportController extends Controller
{
    public function store(StoreNoticeExportRequest $request, Notice $notice, ExportService $service): JsonResponse
    {
        $export = $service->request(
            ExportType::Notice,
            $request->enum('format', ExportFormat::class),
            ['id' => $notice->id],
        );

        return ExportResource::make($export)->response()->setStatusCode(202);
    }
}

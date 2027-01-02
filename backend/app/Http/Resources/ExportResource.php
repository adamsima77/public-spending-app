<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\ExportStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Export */
class ExportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'format' => $this->format->value,
            'status' => $this->status->value,
            'download_url' => $this->status === ExportStatus::Done ? route('v1.exports.download', $this->resource) : null,
        ];
    }
}

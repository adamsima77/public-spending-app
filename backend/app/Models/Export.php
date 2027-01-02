<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ExportFormat;
use App\Enums\ExportStatus;
use App\Enums\ExportType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Export extends Model
{
    use HasUuids;

    protected $fillable = ['type', 'format', 'params', 'status', 'path'];

    protected $casts = [
        'type' => ExportType::class,
        'format' => ExportFormat::class,
        'params' => 'array',
        'status' => ExportStatus::class,
    ];

    public function fileName(): string
    {
        return $this->type->definition()->fileName($this->params, $this->format);
    }
}

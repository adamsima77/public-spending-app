<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\ExportFormat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNoticeExportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['format' => ['required', Rule::enum(ExportFormat::class)]];
    }
}

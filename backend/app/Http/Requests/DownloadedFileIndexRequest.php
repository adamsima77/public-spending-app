<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\DownloadedFileFilters;
use App\DTOs\PaginationData;
use Illuminate\Foundation\Http\FormRequest;

class DownloadedFileIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'status_id' => ['nullable', 'integer', 'exists:etl_statuses,id'],
            'format' => ['nullable', 'string', 'max:16'],
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'in:5,10,25,50,100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toDto(): DownloadedFileFilters
    {
        $data = $this->validated();

        return new DownloadedFileFilters(
            pagination: new PaginationData(
                perPage: (int) ($data['per_page'] ?? 25),
                page: (int) ($data['page'] ?? 1),
            ),
            statusId: isset($data['status_id']) ? (int) $data['status_id'] : null,
            format: $data['format'] ?? null,
            search: $data['search'] ?? null,
        );
    }
}

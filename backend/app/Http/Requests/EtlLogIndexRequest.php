<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\EtlLogFilters;
use App\DTOs\PaginationData;
use Illuminate\Foundation\Http\FormRequest;

class EtlLogIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'file_id' => ['nullable', 'integer', 'exists:downloaded_files,id'],
            'level' => ['nullable', 'string', 'in:info,warning,error'],
            'search' => ['nullable', 'string', 'max:255'],
            'created_from' => ['nullable', 'date'],
            'created_to' => ['nullable', 'date', 'after_or_equal:created_from'],
            'per_page' => ['nullable', 'integer', 'in:5,10,25,50,100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toDto(): EtlLogFilters
    {
        $data = $this->validated();

        return new EtlLogFilters(
            pagination: new PaginationData(
                perPage: (int) ($data['per_page'] ?? 25),
                page: (int) ($data['page'] ?? 1),
            ),
            fileId: isset($data['file_id']) ? (int) $data['file_id'] : null,
            level: $data['level'] ?? null,
            search: $data['search'] ?? null,
            createdFrom: $data['created_from'] ?? null,
            createdTo: $data['created_to'] ?? null,
        );
    }
}

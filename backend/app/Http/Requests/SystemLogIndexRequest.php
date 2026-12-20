<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\PaginationData;
use App\DTOs\SystemLogFilters;
use Illuminate\Foundation\Http\FormRequest;

class SystemLogIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'type' => ['nullable', 'string', 'max:32'],
            'event' => ['nullable', 'string', 'max:64'],
            'method' => ['nullable', 'string', 'max:16'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'created_from' => ['nullable', 'date'],
            'created_to' => ['nullable', 'date', 'after_or_equal:created_from'],
            'per_page' => ['nullable', 'integer', 'in:5,10,25,50,100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toDto(): SystemLogFilters
    {
        $data = $this->validated();

        return new SystemLogFilters(
            pagination: new PaginationData(
                perPage: (int) ($data['per_page'] ?? 25),
                page: (int) ($data['page'] ?? 1),
            ),
            type: $data['type'] ?? null,
            event: $data['event'] ?? null,
            method: $data['method'] ?? null,
            userId: isset($data['user_id']) ? (int) $data['user_id'] : null,
            createdFrom: $data['created_from'] ?? null,
            createdTo: $data['created_to'] ?? null,
        );
    }
}

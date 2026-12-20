<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\CpvCodeFilters;
use App\DTOs\PaginationData;
use Illuminate\Foundation\Http\FormRequest;

class CpvCodeIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'level' => ['nullable', 'integer', 'min:1'],
            'parent_code' => ['nullable', 'string', 'exists:cpv_codes,code'],
            'per_page' => ['nullable', 'integer', 'in:5,10,25,50,100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toDto(): CpvCodeFilters
    {
        $data = $this->validated();

        return new CpvCodeFilters(
            pagination: new PaginationData(
                perPage: (int) ($data['per_page'] ?? 50),
                page: (int) ($data['page'] ?? 1),
            ),
            search: $data['search'] ?? null,
            level: isset($data['level']) ? (int) $data['level'] : null,
            parentCode: $data['parent_code'] ?? null,
        );
    }
}

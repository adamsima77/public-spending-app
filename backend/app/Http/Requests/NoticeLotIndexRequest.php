<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\NoticeLotFilters;
use App\DTOs\PaginationData;
use Illuminate\Foundation\Http\FormRequest;

class NoticeLotIndexRequest extends FormRequest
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
            'procedure_id' => ['nullable', 'integer', 'exists:procedures,id'],
            'main_cpv' => ['nullable', 'string', 'exists:cpv_codes,code'],
            'nuts_code' => ['nullable', 'string', 'exists:nut_codes,code'],
            'eu_funded' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'in:5,10,25,50,100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toDto(): NoticeLotFilters
    {
        $data = $this->validated();

        return new NoticeLotFilters(
            pagination: new PaginationData(
                perPage: (int) ($data['per_page'] ?? 25),
                page: (int) ($data['page'] ?? 1),
            ),
            search: $data['search'] ?? null,
            procedureId: isset($data['procedure_id']) ? (int) $data['procedure_id'] : null,
            mainCpv: $data['main_cpv'] ?? null,
            nutsCode: $data['nuts_code'] ?? null,
            euFunded: isset($data['eu_funded']) ? (bool) $data['eu_funded'] : null,
        );
    }
}

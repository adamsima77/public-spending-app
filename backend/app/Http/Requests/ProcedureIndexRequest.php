<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\PaginationData;
use App\DTOs\ProcedureFilters;
use Illuminate\Foundation\Http\FormRequest;

class ProcedureIndexRequest extends FormRequest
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
            'procedure_type' => ['nullable', 'string', 'max:32'],
            'buyer_id' => ['nullable', 'integer', 'exists:organizations,id'],
            'main_cpv' => ['nullable', 'string', 'exists:cpv_codes,code'],
            'nuts_code' => ['nullable', 'string', 'exists:nut_codes,code'],
            'per_page' => ['nullable', 'integer', 'in:5,10,25,50,100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toDto(): ProcedureFilters
    {
        $data = $this->validated();

        return new ProcedureFilters(
            pagination: new PaginationData(
                perPage: (int) ($data['per_page'] ?? 25),
                page: (int) ($data['page'] ?? 1),
            ),
            procedureType: $data['procedure_type'] ?? null,
            buyerId: isset($data['buyer_id']) ? (int) $data['buyer_id'] : null,
            mainCpv: $data['main_cpv'] ?? null,
            nutsCode: $data['nuts_code'] ?? null,
            search: $data['search'] ?? null,
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\OrganizationDetailData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrganizationDetailRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'role' => ['sometimes', Rule::in(['buyer', 'supplier'])],
        ];
    }

    public function toDto(int $organizationId): OrganizationDetailData
    {
        $data = $this->validated();

        return new OrganizationDetailData(
            organizationId: $organizationId,
            perPage: (int) ($data['per_page'] ?? 25),
            page: (int) ($data['page'] ?? 1),
            role: $data['role'] ?? 'buyer',
        );
    }
}

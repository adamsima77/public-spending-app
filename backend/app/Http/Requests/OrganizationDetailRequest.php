<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\OrganizationDetailData;
use App\Models\Organization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrganizationDetailRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'in:5,10,25,50,100'],
            'role' => ['sometimes', Rule::in(['buyer', 'supplier'])],
        ];
    }

    public function toDto(Organization $organization): OrganizationDetailData
    {
        $data = $this->validated();

        return new OrganizationDetailData(
            organization: $organization,
            perPage: (int) ($data['per_page'] ?? 25),
            page: (int) ($data['page'] ?? 1),
            role: $data['role'] ?? 'buyer',
        );
    }
}

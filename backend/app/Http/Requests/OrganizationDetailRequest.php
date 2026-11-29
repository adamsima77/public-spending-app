<?php

declare(strict_types=1);

namespace App\Http\Requests;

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

    public function perPage(): int
    {
        return $this->integer('per_page', 25);
    }

    public function role(): string
    {
        return $this->input('role', 'buyer');
    }
}

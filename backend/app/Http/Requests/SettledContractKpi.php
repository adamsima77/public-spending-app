<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\SettledContractKpiFilters;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SettledContractKpi extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'buyer_id' => ['nullable', 'integer', 'exists:organizations,id'],
        ];
    }

    public function toDto(): SettledContractKpiFilters
    {
        $data = $this->validated();

        return new SettledContractKpiFilters(
            buyerId: isset($data['buyer_id']) ? (int) $data['buyer_id'] : null,
        );
    }
}

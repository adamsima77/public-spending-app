<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\PaginationData;
use App\DTOs\SettledContractFilters;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SettledContractIndexFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'notice_id' => ['nullable', 'string', 'max:100'],
            'procedure_id' => ['nullable', 'integer', 'min:1'],
            'buyer_id' => ['nullable', 'integer', 'exists:organizations,id'],
            'conclusion_from' => ['nullable', 'date_format:Y-m-d'],
            'conclusion_to' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when($this->filled('conclusion_from'), ['after_or_equal:conclusion_from']),
            ],
            'has_url' => ['nullable', 'boolean'],
            'has_tenders' => ['nullable', 'boolean'],
            'only_current' => ['nullable', 'boolean'],
            'supplier_id' => ['nullable', 'integer', 'exists:organizations,id'],
            'contract_type' => ['nullable', 'array', 'max:50'],
            'contract_type.*' => ['string', 'max:32'],
            'procedure_type' => ['nullable', 'array', 'max:50'],
            'procedure_type.*' => ['string', 'max:32'],
            'cpv' => ['nullable', 'string', 'regex:/^\d{2,8}$/'],
            'nuts' => ['nullable', 'string', 'regex:/^[A-Za-z0-9]{1,5}$/'],
            'value_from' => ['nullable', 'numeric', 'min:0'],
            'value_to' => [
                'nullable',
                'numeric',
                'min:0',
                Rule::when($this->filled('value_from'), ['gte:value_from']),
            ],
            'single_bid' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['id', 'conclusion_date', 'created_at', 'title', 'contract_number'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'in:5,10,25,50,100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toDto(): SettledContractFilters
    {
        $data = $this->validated();

        return new SettledContractFilters(
            pagination: new PaginationData(
                perPage: (int) ($data['per_page'] ?? 25),
                page: (int) ($data['page'] ?? 1),
            ),
            search: $data['search'] ?? null,
            noticeId: $data['notice_id'] ?? null,
            procedureId: isset($data['procedure_id']) ? (int) $data['procedure_id'] : null,
            buyerId: isset($data['buyer_id']) ? (int) $data['buyer_id'] : null,
            conclusionFrom: $data['conclusion_from'] ?? null,
            conclusionTo: $data['conclusion_to'] ?? null,
            hasUrl: isset($data['has_url']) ? (bool) $data['has_url'] : null,
            hasTenders: isset($data['has_tenders']) ? (bool) $data['has_tenders'] : null,
            onlyCurrent: isset($data['only_current']) ? (bool) $data['only_current'] : null,
            supplierId: isset($data['supplier_id']) ? (int) $data['supplier_id'] : null,
            contractTypes: $data['contract_type'] ?? null,
            procedureTypes: $data['procedure_type'] ?? null,
            cpv: $data['cpv'] ?? null,
            nuts: isset($data['nuts']) ? strtoupper($data['nuts']) : null,
            valueFrom: isset($data['value_from']) ? (float) $data['value_from'] : null,
            valueTo: isset($data['value_to']) ? (float) $data['value_to'] : null,
            singleBid: isset($data['single_bid']) ? (bool) $data['single_bid'] : null,
            sort: $data['sort'] ?? 'conclusion_date',
            direction: $data['direction'] ?? 'desc',
        );
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['contract_type', 'procedure_type'] as $key) {
            $value = $this->input($key . '[]', $this->input($key));

            if (is_string($value) && $value !== '') {
                $value = array_values(array_filter(array_map('trim', explode(',', $value))));
            }

            if (is_array($value)) {
                $normalized[$key] = $value;
            }
        }

        foreach (['has_url', 'has_tenders', 'only_current', 'single_bid'] as $key) {
            if ($this->has($key)) {
                $normalized[$key] = filter_var($this->input($key), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            }
        }

        $this->merge($normalized);
    }
}

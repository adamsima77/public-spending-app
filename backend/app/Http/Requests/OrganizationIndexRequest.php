<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\OrganizationFilters;
use App\DTOs\PaginationData;
use Illuminate\Foundation\Http\FormRequest;

class OrganizationIndexRequest extends FormRequest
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

            'country' => ['nullable', 'array', 'max:50'],
            'country.*' => ['string', 'size:3'],

            'company_size' => ['nullable', 'array'],
            'company_size.*' => ['string', 'exists:cl_company_sizes,code'],
            'without_company_size' => ['nullable', 'boolean'],

            'role' => ['nullable', 'array'],
            'role.*' => ['string', 'in:buyer,supplier,tender_organization,other'],

            'nuts' => ['nullable', 'string', 'regex:/^[A-Za-z0-9]{1,5}$/'],
            'cpv' => ['nullable', 'string', 'regex:/^\d{2,8}$/'],
            'contract_type' => ['nullable', 'array', 'max:50'],
            'contract_type.*' => ['string', 'max:32'],

            'buyer_id' => ['nullable', 'integer', 'exists:organizations,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:organizations,id'],

            'value_from' => ['nullable', 'numeric', 'min:0'],
            'value_to' => ['nullable', 'numeric', 'min:0'],
            'wins_from' => ['nullable', 'integer', 'min:0'],
            'wins_to' => ['nullable', 'integer', 'min:0'],
            'single_bid' => ['nullable', 'boolean'],

            'sort' => ['nullable', 'string', 'in:name,cin,town,country,company_size,created_at'],
            'direction' => ['nullable', 'string', 'in:asc,desc'],

            'per_page' => ['nullable', 'integer', 'in:5,10,25,50,100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toDto(): OrganizationFilters
    {
        $data = $this->validated();

        return new OrganizationFilters(
            pagination: new PaginationData(
                perPage: (int) ($data['per_page'] ?? 25),
                page: (int) ($data['page'] ?? 1),
            ),
            search: $data['search'] ?? null,
            companySizes: $data['company_size'] ?? null,
            withoutCompanySize: isset($data['without_company_size'])
                ? (bool) $data['without_company_size']
                : null,
            countries: $data['country'] ?? null,
            roles: $data['role'] ?? null,
            nuts: isset($data['nuts']) ? strtoupper($data['nuts']) : null,
            cpv: $data['cpv'] ?? null,
            contractTypes: $data['contract_type'] ?? null,
            buyerId: isset($data['buyer_id']) ? (int) $data['buyer_id'] : null,
            supplierId: isset($data['supplier_id']) ? (int) $data['supplier_id'] : null,
            valueFrom: isset($data['value_from']) ? (float) $data['value_from'] : null,
            valueTo: isset($data['value_to']) ? (float) $data['value_to'] : null,
            winsFrom: isset($data['wins_from']) ? (int) $data['wins_from'] : null,
            winsTo: isset($data['wins_to']) ? (int) $data['wins_to'] : null,
            singleBid: isset($data['single_bid']) ? (bool) $data['single_bid'] : null,
            sort: $data['sort'] ?? 'name',
            direction: $data['direction'] ?? 'asc',
        );
    }

    protected function prepareForValidation(): void
    {
        foreach (['country', 'company_size', 'role', 'contract_type'] as $key) {
            $value = $this->input($key);

            if (is_string($value) && $value !== '') {
                $this->merge([
                    $key => array_values(array_filter(array_map('trim', explode(',', $value)))),
                ]);
            }
        }

        foreach (['single_bid', 'without_company_size'] as $key) {
            if ($this->has($key)) {
                $this->merge([
                    $key => filter_var($this->input($key), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
                ]);
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\NoticeFilters;
use App\DTOs\PaginationData;
use Illuminate\Foundation\Http\FormRequest;

class NoticeIndexRequest extends FormRequest
{
    private const ARRAY_KEYS = ['notice_type', 'form_type', 'contract_type', 'procedure_type'];

    private const BOOLEAN_KEYS = ['is_latest', 'eu_funded', 'single_bid', 'has_contract'];

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'notice_type' => ['nullable', 'array', 'max:50'],
            'notice_type.*' => ['string', 'max:32'],
            'form_type' => ['nullable', 'array', 'max:50'],
            'form_type.*' => ['string', 'max:32'],
            'procedure_id' => ['nullable', 'integer', 'exists:procedures,id'],
            'is_latest' => ['nullable', 'boolean'],
            'published_from' => ['nullable', 'date_format:Y-m-d'],
            'published_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:published_from'],
            'cpv' => ['nullable', 'string', 'regex:/^\d{2,8}$/'],
            'nuts' => ['nullable', 'string', 'alpha_num', 'max:5'],
            'contract_type' => ['nullable', 'array', 'max:10'],
            'contract_type.*' => ['string', 'max:32'],
            'procedure_type' => ['nullable', 'array', 'max:20'],
            'procedure_type.*' => ['string', 'max:32'],
            'value_from' => ['nullable', 'numeric', 'min:0'],
            'value_to' => ['nullable', 'numeric', 'min:0', ...($this->filled('value_from') ? ['gte:value_from'] : [])],
            'buyer_id' => ['nullable', 'integer', 'exists:organizations,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:organizations,id'],
            'eu_funded' => ['nullable', 'boolean'],
            'single_bid' => ['nullable', 'boolean'],
            'has_contract' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'string', 'in:title,notice_id,notice_type,published_at,issue_date,created_at'],
            'direction' => ['nullable', 'string', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'in:5,10,25,50,100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toDto(): NoticeFilters
    {
        $data = $this->validated();

        $int = fn(string $key): ?int => isset($data[$key]) ? (int) $data[$key] : null;
        $float = fn(string $key): ?float => isset($data[$key]) ? (float) $data[$key] : null;
        $bool = fn(string $key): ?bool => isset($data[$key]) ? (bool) $data[$key] : null;

        return new NoticeFilters(
            pagination: new PaginationData(
                perPage: (int) ($data['per_page'] ?? 25),
                page: (int) ($data['page'] ?? 1),
            ),
            search: $data['search'] ?? null,
            noticeTypes: $data['notice_type'] ?? null,
            formTypes: $data['form_type'] ?? null,
            procedureId: $int('procedure_id'),
            isLatest: $bool('is_latest'),
            publishedFrom: $data['published_from'] ?? null,
            publishedTo: $data['published_to'] ?? null,
            sort: $data['sort'] ?? 'created_at',
            direction: $data['direction'] ?? 'desc',
            cpv: $data['cpv'] ?? null,
            nuts: $data['nuts'] ?? null,
            contractTypes: $data['contract_type'] ?? null,
            procedureTypes: $data['procedure_type'] ?? null,
            valueFrom: $float('value_from'),
            valueTo: $float('value_to'),
            buyerId: $int('buyer_id'),
            supplierId: $int('supplier_id'),
            euFunded: $bool('eu_funded'),
            singleBid: $bool('single_bid'),
            hasContract: $bool('has_contract'),
        );
    }

    protected function prepareForValidation(): void
    {
        foreach (self::ARRAY_KEYS as $key) {
            $value = $this->input($key . '[]', $this->input($key));

            if (is_string($value) && $value !== '') {
                $value = array_values(array_filter(array_map('trim', explode(',', $value))));
            }

            if (is_array($value)) {
                $this->merge([$key => $value]);
            }
        }

        foreach (self::BOOLEAN_KEYS as $key) {
            if ($this->filled($key)) {
                $this->merge([
                    $key => filter_var($this->input($key), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
                ]);
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\NoticeFilters;
use App\DTOs\PaginationData;
use Illuminate\Foundation\Http\FormRequest;

class NoticeIndexRequest extends FormRequest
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
            'notice_type' => ['nullable', 'array', 'max:50'],
            'notice_type.*' => ['string', 'max:32'],
            'form_type' => ['nullable', 'array', 'max:50'],
            'form_type.*' => ['string', 'max:32'],
            'procedure_id' => ['nullable', 'integer', 'exists:procedures,id'],
            'is_latest' => ['nullable', 'boolean'],
            'published_from' => ['nullable', 'date_format:Y-m-d'],
            'published_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:published_from'],
            'sort' => ['nullable', 'string', 'in:title,notice_id,notice_type,published_at,issue_date,created_at'],
            'direction' => ['nullable', 'string', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'in:5,10,25,50,100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toDto(): NoticeFilters
    {
        $data = $this->validated();

        return new NoticeFilters(
            pagination: new PaginationData(
                perPage: (int) ($data['per_page'] ?? 25),
                page: (int) ($data['page'] ?? 1),
            ),
            search: $data['search'] ?? null,
            noticeTypes: $data['notice_type'] ?? null,
            formTypes: $data['form_type'] ?? null,
            procedureId: isset($data['procedure_id']) ? (int) $data['procedure_id'] : null,
            isLatest: isset($data['is_latest']) ? (bool) $data['is_latest'] : null,
            publishedFrom: $data['published_from'] ?? null,
            publishedTo: $data['published_to'] ?? null,
            sort: $data['sort'] ?? 'created_at',
            direction: $data['direction'] ?? 'desc',
        );
    }

    protected function prepareForValidation(): void
    {
        foreach (['notice_type', 'form_type'] as $key) {
            $value = $this->input($key . '[]', $this->input($key));

            if (is_string($value) && $value !== '') {
                $value = array_values(array_filter(array_map('trim', explode(',', $value))));
            }

            if (is_array($value)) {
                $this->merge([$key => $value]);
            }
        }

        if ($this->has('is_latest')) {
            $this->merge([
                'is_latest' => filter_var(
                    $this->input('is_latest'),
                    FILTER_VALIDATE_BOOLEAN,
                    FILTER_NULL_ON_FAILURE,
                ),
            ]);
        }
    }
}

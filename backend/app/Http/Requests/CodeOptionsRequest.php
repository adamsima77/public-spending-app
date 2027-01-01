<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\CodeOptionsData;
use Illuminate\Foundation\Http\FormRequest;

class CodeOptionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'selected_code' => ['nullable', 'string', 'max:10'],
        ];
    }

    public function toDto(): CodeOptionsData
    {
        $data = $this->validated();

        return new CodeOptionsData(
            search: $data['search'] ?? null,
            selectedCode: $data['selected_code'] ?? null,
        );
    }
}

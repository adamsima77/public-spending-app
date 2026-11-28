<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property array{
 *     as_buyer: \Illuminate\Support\Collection<int, array{year: int, procedures_count: int, estimated_value: float}>,
 *     as_supplier: \Illuminate\Support\Collection<int, array{year: int, won_lots_count: int, won_value: float}>
 * } $resource
 */
class OrganizationTimelineResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'as_buyer' => collect($this->resource['as_buyer'])
                ->map(fn(array $year): array => [
                    'year' => (int) $year['year'],
                    'procedures_count' => (int) $year['procedures_count'],
                    'estimated_value' => (float) $year['estimated_value'],
                ])
                ->all(),
            'as_supplier' => collect($this->resource['as_supplier'])
                ->map(fn(array $year): array => [
                    'year' => (int) $year['year'],
                    'won_lots_count' => (int) $year['won_lots_count'],
                    'won_value' => (float) $year['won_value'],
                ])
                ->all(),
        ];
    }
}

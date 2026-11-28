<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property array{
 *     top_suppliers: \Illuminate\Support\Collection<int, \App\Models\Organization>,
 *     top_cpv: \Illuminate\Support\Collection<int, array{code: string, cpv: ?\App\Models\CpvCode, lots_count: int}>
 * } $resource
 */
class BuyerStatsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'top_suppliers' => collect($this->resource['top_suppliers'])
                ->map(fn($supplier): array => [
                    'id' => (int) $supplier->id,
                    'name' => $supplier->name,
                    'lots_count' => (int) $supplier->getAttribute('lots_count'),
                    'total_value' => (float) $supplier->getAttribute('total_value'),
                ])
                ->all(),
            'top_cpv' => collect($this->resource['top_cpv'])
                ->map(fn(array $item): array => [
                    'code' => $item['code'],
                    'cpv' => $item['cpv'] === null ? null : new CpvCodeResource($item['cpv']),
                    'lots_count' => (int) $item['lots_count'],
                ])
                ->all(),
        ];
    }
}

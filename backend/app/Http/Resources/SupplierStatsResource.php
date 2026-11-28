<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property array{
 *     top_buyers: \Illuminate\Support\Collection<int, array{id: int, name: string, lots_count: int, total_value: float}>,
 *     top_cpv: \Illuminate\Support\Collection<int, array{code: string, cpv: ?\App\Models\CpvCode, lots_count: int}>
 * } $resource
 */
class SupplierStatsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'top_buyers' => collect($this->resource['top_buyers'])
                ->map(fn(array $buyer): array => [
                    'id' => (int) $buyer['id'],
                    'name' => $buyer['name'],
                    'lots_count' => (int) $buyer['lots_count'],
                    'total_value' => (float) $buyer['total_value'],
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

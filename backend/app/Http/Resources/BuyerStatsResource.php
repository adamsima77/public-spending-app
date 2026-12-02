<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read \Illuminate\Support\Collection<int, \App\DTOs\OrganizationTopPartyData> $topSuppliers
 * @property-read \Illuminate\Support\Collection<int, \App\DTOs\OrganizationTopCpvData> $topCpv
 */
class BuyerStatsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'top_suppliers' => $this->topSuppliers
                ->map(fn($supplier): array => [
                    'id' => $supplier->id,
                    'name' => $supplier->name,
                    'lots_count' => $supplier->lotsCount,
                    'total_value' => $supplier->totalValue,
                ])
                ->all(),
            'top_cpv' => $this->topCpv
                ->map(fn($item): array => [
                    'code' => $item->code,
                    'cpv' => $item->cpv === null ? null : new CpvCodeResource($item->cpv),
                    'lots_count' => $item->lotsCount,
                ])
                ->all(),
        ];
    }
}

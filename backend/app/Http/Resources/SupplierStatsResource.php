<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read \Illuminate\Support\Collection<int, \App\DTOs\OrganizationTopPartyData> $topBuyers
 * @property-read \Illuminate\Support\Collection<int, \App\DTOs\OrganizationTopCpvData> $topCpv
 */
class SupplierStatsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'top_buyers' => $this->topBuyers
                ->map(fn($buyer): array => [
                    'id' => $buyer->id,
                    'name' => $buyer->name,
                    'lots_count' => $buyer->lotsCount,
                    'total_value' => $buyer->totalValue,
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

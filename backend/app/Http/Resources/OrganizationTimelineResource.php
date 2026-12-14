<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read \Illuminate\Support\Collection<int, \App\DTOs\OrganizationBuyerTimelineItemData> $asBuyer
 * @property-read \Illuminate\Support\Collection<int, \App\DTOs\OrganizationSupplierTimelineItemData> $asSupplier
 */
class OrganizationTimelineResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'as_buyer' => $this->asBuyer
                ->map(fn($year): array => [
                    'year' => $year->year,
                    'procedures_count' => $year->proceduresCount,
                    'estimated_value' => $year->estimatedValue,
                    'awarded_value' => $year->awardedValue,
                ])
                ->all(),
            'as_supplier' => $this->asSupplier
                ->map(fn($year): array => [
                    'year' => $year->year,
                    'won_lots_count' => $year->wonLotsCount,
                    'won_value' => $year->wonValue,
                ])
                ->all(),
        ];
    }
}

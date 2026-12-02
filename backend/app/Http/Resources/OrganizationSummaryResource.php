<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read \App\Models\Organization $organization
 * @property-read \App\DTOs\OrganizationRolesData $roles
 * @property-read \App\DTOs\OrganizationBuyerSummaryData $buyer
 * @property-read \App\DTOs\OrganizationSupplierSummaryData $supplier
 * @property-read \App\DTOs\OrganizationBidderSummaryData $bidder
 */
class OrganizationSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'organization' => new OrganizationResource($this->organization),
            'roles' => [
                'buyer' => $this->roles->buyer,
                'supplier' => $this->roles->supplier,
                'bidder' => $this->roles->bidder,
            ],
            'buyer' => [
                'procedures_count' => $this->buyer->proceduresCount,
                'awarded_procedures_count' => $this->buyer->awardedProceduresCount,
                'total_estimated_value_eur' => $this->buyer->totalEstimatedValueEur,
                'total_actual_value_eur' => $this->buyer->totalActualValueEur,
            ],
            'supplier' => [
                'won_lots_count' => $this->supplier->wonLotsCount,
                'total_won_value_eur' => $this->supplier->totalWonValueEur,
            ],
            'bidder' => [
                'tenders_count' => $this->bidder->tendersCount,
                'lots_bid_on' => $this->bidder->lotsBidOn,
            ],
        ];
    }
}

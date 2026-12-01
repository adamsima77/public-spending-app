<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrganizationSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'organization' => new OrganizationResource($this->resource['organization']),
            'roles' => [
                'buyer' => (bool) $this->resource['roles']['buyer'],
                'supplier' => (bool) $this->resource['roles']['supplier'],
                'bidder' => (bool) $this->resource['roles']['bidder'],
            ],
            'buyer' => [
                'procedures_count' => (int) $this->resource['buyer']['procedures_count'],
                'awarded_procedures_count' => (int) $this->resource['buyer']['awarded_procedures_count'],
                'total_estimated_value_eur' => (float) $this->resource['buyer']['total_estimated_value_eur'],
                'total_actual_value_eur' => (float) $this->resource['buyer']['total_actual_value_eur'],
            ],
            'supplier' => [
                'won_lots_count' => (int) $this->resource['supplier']['won_lots_count'],
                'total_won_value_eur' => (float) $this->resource['supplier']['total_won_value_eur'],
            ],
            'bidder' => [
                'tenders_count' => (int) $this->resource['bidder']['tenders_count'],
                'lots_bid_on' => (int) $this->resource['bidder']['lots_bid_on'],
            ],
        ];
    }
}

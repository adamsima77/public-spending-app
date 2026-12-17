<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LotSupplierResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'lot_id' => $this->resource->lot_id,
            'organization_id' => $this->resource->organization_id,
            'winning_amount' => $this->resource->winning_amount,
            'winning_currency' => $this->resource->winning_currency,
            'organization' => new OrganizationResource($this->whenLoaded('organization')),
        ];
    }
}

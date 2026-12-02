<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read int $totalOrganizations
 * @property-read int $buyers
 * @property-read int $suppliers
 * @property-read int $countries
 * @property-read ?float $smeSuppliersPct
 */
class OrganizationKpisResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'total_organizations' => $this->totalOrganizations,
            'buyers' => $this->buyers,
            'suppliers' => $this->suppliers,
            'countries' => $this->countries,
            'sme_suppliers_pct' => $this->smeSuppliersPct !== null
                ? (float) $this->smeSuppliersPct
                : null,
        ];
    }
}

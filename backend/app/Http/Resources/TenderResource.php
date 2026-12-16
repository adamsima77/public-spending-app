<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\TenderDetailData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read TenderDetailData $resource
 */
class TenderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $tender = $this->resource->tender;

        return [
            'id' => $tender->id,
            'notice_id' => $tender->notice_id,
            'notice_record_id' => $tender->notice_record_id,
            'lot_reference' => $tender->lot_reference,
            'lot_id' => $tender->lot_id,
            'tender_ref' => $tender->tender_ref,
            'tender_value' => $tender->tender_value,
            'tender_currency' => $tender->tender_currency,
            'tendering_party_ref' => $tender->tendering_party_ref,
            'subcontracting' => $tender->subcontracting,
            'extra_fields' => $tender->extra_fields,
            'created_at' => $tender->created_at,
            'updated_at' => $tender->updated_at,
            'lot' => $this->when(
                $tender->relationLoaded('lot'),
                fn() => $tender->lot === null ? null : new NoticeLotResource($tender->lot),
            ),
            'notice' => $this->when(
                $tender->relationLoaded('notice'),
                fn() => $tender->notice === null ? null : new NoticeResource($tender->notice),
            ),
            'rank' => $tender->rank,
            'is_winner' => (bool) ($tender->is_winner ?? false),
            'subcontracting_definition' => $this->when(
                $tender->relationLoaded('subcontractingApplicability'),
                fn() => $tender->subcontractingApplicability === null
                    ? null
                    : new CodelistResource($tender->subcontractingApplicability),
            ),
            'organizations' => OrganizationResource::collection(
                $this->when(
                    $tender->relationLoaded('organizations'),
                    fn() => $tender->organizations,
                ),
            ),
            'settled_contracts' => SettledContractResource::collection(
                $this->when(
                    $tender->relationLoaded('settledContracts'),
                    fn() => $tender->settledContracts,
                ),
            ),
        ];
    }
}

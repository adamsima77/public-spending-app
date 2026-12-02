<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\NoticeLotFilters;
use App\Models\NoticeLot;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class NoticeLotService
{
    /** @return LengthAwarePaginator<int, NoticeLot> */
    public function getLots(NoticeLotFilters $filters): LengthAwarePaginator
    {
        $query = NoticeLot::query()->with([
            'procedure.buyer',
            'procedure.cpvCode',
            'procedure.nutCode',
            'procedure.procedureType',
            'procedure.contractNature',
            'cpvCode',
            'nutCode',
            'durationUnit',
            'awardCriterionType',
            'reservedExecutionType',
            'reservedParticipationType',
            'einvoicingPermission',
            'variantsApplicability',
        ]);

        if ($filters->search !== null) {
            $query->where(function (Builder $query) use ($filters): void {
                $query->where('lot_reference', 'like', '%' . $filters->search . '%')
                    ->orWhere('title', 'like', '%' . $filters->search . '%');
            });
        }

        foreach ([
            'procedure_id' => $filters->procedureId,
            'main_cpv' => $filters->mainCpv,
            'nuts_code' => $filters->nutsCode,
            'eu_funded' => $filters->euFunded,
        ] as $field => $value) {
            if ($value !== null) {
                $query->where($field, $value);
            }
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                $filters->pagination->perPage,
                ['*'],
                'page',
                $filters->pagination->page,
            );
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\ProcedureFilters;
use App\Models\Procedure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class ProcedureService
{
    private const DETAIL_RELATIONS = [
        'buyer.nutCode',
        'buyer.companySize',
        'cpvCode',
        'nutCode',
        'procedureType',
        'contractNature',
        'notices.formType',
        'notices.noticeType',
        'noticeLots.cpvCode',
        'noticeLots.nutCode',
    ];

    public function getProcedureDetail(Procedure $procedure): Procedure
    {
        return $procedure->load(self::DETAIL_RELATIONS);
    }

    /** @return LengthAwarePaginator<int, Procedure> */
    public function getAllProcedures(ProcedureFilters $filters): LengthAwarePaginator
    {
        $query = Procedure::query()->with([
            'buyer.nutCode',
            'buyer.companySize',
            'cpvCode',
            'nutCode',
            'procedureType',
            'contractNature',
        ]);

        foreach ([
            'procedure_type' => $filters->procedureType,
            'buyer_id' => $filters->buyerId,
            'main_cpv' => $filters->mainCpv,
            'nuts_code' => $filters->nutsCode,
        ] as $field => $value) {
            if ($value !== null) {
                $query->where($field, $value);
            }
        }

        if ($filters->search !== null) {
            $query->where(function (Builder $query) use ($filters): void {
                $query->where('procedure_reference', 'like', '%' . $filters->search . '%')
                    ->orWhere('procedure_identifier', 'like', '%' . $filters->search . '%')
                    ->orWhere('title', 'like', '%' . $filters->search . '%');
            });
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

<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\ProcedureFilters;
use App\Models\Procedure;
use App\Services\Cache\RemembersByVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class ProcedureService
{
    use RemembersByVersion;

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
        // Detail graphs are cached at the HTTP/Resource layer, outside this service.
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

        $procedureType = $this->normalizeFilterString($filters->procedureType);
        $mainCpv = $this->normalizeFilterString($filters->mainCpv);
        $nutsCode = $this->normalizeFilterString($filters->nutsCode);

        foreach ([
            'procedure_type' => $procedureType,
            'buyer_id' => $filters->buyerId,
            'main_cpv' => $mainCpv,
            'nuts_code' => $nutsCode,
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

        $query->orderByDesc('created_at')->orderByDesc('id');

        if ($filters->search !== null) {
            return $query->paginate(
                $filters->pagination->perPage,
                ['*'],
                'page',
                $filters->pagination->page,
            );
        }

        $key = $this->versionedCacheKeyFor('procedure:list', [
            'procedure_type' => $procedureType,
            'buyer_id' => $filters->buyerId,
            'main_cpv' => $mainCpv,
            'nuts_code' => $nutsCode,
            'page' => $filters->pagination->page,
            'per_page' => $filters->pagination->perPage,
        ]);

        return $this->rememberPaginatorIds(
            $key,
            3 * 60 * 60,
            $filters->pagination->perPage,
            $filters->pagination->page,
            fn(): array => $this->loadPageIdsAndTotal(
                $query,
                $filters->pagination->perPage,
                $filters->pagination->page,
            ),
            fn(array $ids) => (clone $query)->whereKey($ids)->get(),
        );
    }
}

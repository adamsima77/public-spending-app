<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\NoticeLotFilters;
use App\Models\NoticeLot;
use App\Services\Cache\RemembersByVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class NoticeLotService
{
    use RemembersByVersion;

    private const DETAIL_RELATIONS = [
        'procedure.buyer.nutCode',
        'procedure.buyer.companySize',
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
        'suppliers.nutCode',
        'suppliers.companySize',
        'lotResults.awardOutcome',
        'lotResults.nonAwardReason',
        'lotResults.submissionStats',
        'tenders.organizations.nutCode',
        'tenders.organizations.companySize',
        'tenders.subcontractingApplicability',
        'tenders.settledContracts',
    ];

    public function getNoticeLotDetail(NoticeLot $noticeLot): NoticeLot
    {
        // Detail graphs are cached at the HTTP/Resource layer, outside this service.
        return $noticeLot->load(self::DETAIL_RELATIONS);
    }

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

        $mainCpv = $this->normalizeFilterString($filters->mainCpv);
        $nutsCode = $this->normalizeFilterString($filters->nutsCode);

        foreach ([
            'procedure_id' => $filters->procedureId,
            'main_cpv' => $mainCpv,
            'nuts_code' => $nutsCode,
            'eu_funded' => $filters->euFunded,
        ] as $field => $value) {
            if ($value !== null) {
                $query->where($field, $value);
            }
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

        $key = $this->versionedCacheKeyFor('notice-lot:list', [
            'procedure_id' => $filters->procedureId,
            'main_cpv' => $mainCpv,
            'nuts_code' => $nutsCode,
            'eu_funded' => $filters->euFunded,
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

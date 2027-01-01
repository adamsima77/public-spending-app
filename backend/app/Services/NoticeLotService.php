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
        'tenders.notice',
        'tenders.subcontractingApplicability',
        'tenders.settledContracts',
    ];

    public function getNoticeLotDetail(NoticeLot $noticeLot): NoticeLot
    {
        // Detail graphs are cached at the HTTP/Resource layer, outside this service.
        return $noticeLot->load(self::DETAIL_RELATIONS);
    }

    public function resolveRouteIdentifier(string $identifier): NoticeLot
    {
        if (ctype_digit($identifier)) {
            return NoticeLot::query()->findOrFail((int) $identifier);
        }

        if (str_contains($identifier, '~')) {
            [$procedureIdentifier, $lotReference] = array_pad(explode('~', $identifier, 2), 2, null);

            if ($lotReference === null || $procedureIdentifier === '') {
                abort(404);
            }

            return $this->findLotByExternalIdentifierParts($procedureIdentifier, $lotReference);
        }

        $parts = explode('-', $identifier);

        if (count($parts) < 2) {
            abort(404);
        }

        for ($split = count($parts) - 1; $split > 0; $split--) {
            $lot = $this->findLotByExternalIdentifierParts(
                implode('-', array_slice($parts, 0, $split)),
                implode('-', array_slice($parts, $split)),
                false,
            );

            if ($lot !== null) {
                return $lot;
            }
        }

        abort(404);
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

    private function findLotByExternalIdentifierParts(
        string $procedureIdentifier,
        string $lotReference,
        bool $failOnMissing = true,
    ): ?NoticeLot {
        $query = NoticeLot::query()
            ->where('lot_reference', $lotReference)
            ->whereHas(
                'procedure',
                fn(Builder $query) => $query->where('procedure_identifier', $procedureIdentifier),
            );

        return $failOnMissing ? $query->firstOrFail() : $query->first();
    }
}

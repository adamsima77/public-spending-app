<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\SettledContractContractStatsData;
use App\DTOs\SettledContractCoverageData;
use App\DTOs\SettledContractFilters;
use App\DTOs\SettledContractKpiData;
use App\DTOs\SettledContractKpiFilters;
use App\DTOs\SettledContractMonthlyData;
use App\DTOs\SettledContractReachData;
use App\Models\LotResult;
use App\Models\Organization;
use App\Models\SettledContract;
use App\Services\Cache\RemembersByVersion;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SettledContractService
{
    use RemembersByVersion;

    private const DETAIL_RELATIONS = [
        'notice.procedure.buyer',
        'notice.procedure.cpvCode',
        'notice.procedure.nutCode',
        'notice.procedure.procedureType',
        'notice.procedure.contractNature',
        'notice.formType',
        'notice.noticeType',
        'notice.legalBasis',
        'tenders.organizations',
        'tenders.lot',
    ];

    /** @return LengthAwarePaginator<int, SettledContract> */
    public function getSettledContracts(SettledContractFilters $filters): LengthAwarePaginator
    {
        $query = SettledContract::query()->with([
            'notice.procedure.buyer',
            'notice.formType',
            'notice.noticeType',
        ]);
        $noticeId = $this->normalizeFilterString($filters->noticeId);
        $conclusionFrom = $this->normalizeFilterString($filters->conclusionFrom);
        $conclusionTo = $this->normalizeFilterString($filters->conclusionTo);

        if ($filters->search !== null && $filters->search !== '') {
            $term = '%' . addcslashes($filters->search, '%_\\') . '%';

            $query->where(function (Builder $query) use ($term): void {
                $query->where('title', 'ilike', $term)
                    ->orWhere('contract_number', 'ilike', $term)
                    ->orWhere('contract_ref', 'ilike', $term)
                    ->orWhere('notice_id', 'ilike', $term);
            });
        }

        if ($noticeId !== null) {
            $query->where('notice_id', $noticeId);
        }

        if ($filters->procedureId !== null) {
            $query->forProcedure($filters->procedureId);
        }

        if ($filters->buyerId !== null) {
            $query->forBuyer($filters->buyerId);
        }

        if ($conclusionFrom !== null) {
            $query->whereDate('conclusion_date', '>=', $conclusionFrom);
        }

        if ($conclusionTo !== null) {
            $query->whereDate('conclusion_date', '<=', $conclusionTo);
        }

        if ($filters->hasUrl !== null) {
            $filters->hasUrl
                ? $query->withContractUrl()
                : $query->where(fn(Builder $q) => $q->whereNull('contract_url')->orWhere('contract_url', ''));
        }

        if ($filters->hasTenders !== null) {
            $filters->hasTenders
                ? $query->has('tenders')
                : $query->doesntHave('tenders');
        }

        if ($filters->onlyCurrent === true) {
            $query->current();
        }

        $this->applyProcedureFilters($query, $filters);
        $this->applyTenderFilters($query, $filters);

        $allowedSorts = [
            'conclusion_date',
            'title',
            'contract_number',
            'contract_ref',
            'notice_id',
            'id',
        ];
        $sort = in_array($filters->sort, $allowedSorts, true) ? $filters->sort : 'conclusion_date';
        $direction = $filters->direction === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sort, $direction)->orderByDesc('id');

        if ($filters->search !== null && $filters->search !== '') {
            return $query->paginate(
                $filters->pagination->perPage,
                ['*'],
                'page',
                $filters->pagination->page,
            );
        }

        $key = $this->versionedCacheKeyFor('settled-contract:list', [
            'notice_id' => $noticeId,
            'procedure_id' => $filters->procedureId,
            'buyer_id' => $filters->buyerId,
            'conclusion_from' => $conclusionFrom,
            'conclusion_to' => $conclusionTo,
            'has_url' => $filters->hasUrl,
            'has_tenders' => $filters->hasTenders,
            'only_current' => $filters->onlyCurrent,
            'supplier_id' => $filters->supplierId,
            'contract_type' => $filters->contractTypes,
            'procedure_type' => $filters->procedureTypes,
            'cpv' => $filters->cpv,
            'nuts' => $filters->nuts,
            'value_from' => $filters->valueFrom,
            'value_to' => $filters->valueTo,
            'single_bid' => $filters->singleBid,
            'sort' => $sort,
            'direction' => $direction,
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

    public function getSettledContract(SettledContract $settledContract): SettledContract
    {
        // Detail graphs are cached at the HTTP/Resource layer, outside this service.
        $settledContract
            ->load(self::DETAIL_RELATIONS)
            ->loadSum('tenders as contract_value', 'tender_value');

        $tender = $settledContract->tenders->first();
        $settledContract->setAttribute(
            'contract_currency',
            $settledContract->tenders->pluck('tender_currency')->filter()->unique()->count() === 1
                ? $tender?->tender_currency
                : null,
        );

        return $settledContract;
    }

    public function resolveRouteIdentifier(string $identifier): SettledContract
    {
        if (ctype_digit($identifier)) {
            return SettledContract::query()->findOrFail((int) $identifier);
        }

        if (str_contains($identifier, '~')) {
            [$noticeId, $versionOrContractRef, $contractRef] = array_pad(explode('~', $identifier, 3), 3, null);

            if ($noticeId === '' || $versionOrContractRef === null) {
                abort(404);
            }

            return $this->findContractByExternalIdentifierParts($noticeId, $versionOrContractRef, $contractRef);
        }

        $parts = explode('-', $identifier);

        if (count($parts) < 2) {
            abort(404);
        }

        for ($noticeEnd = count($parts) - 2; $noticeEnd > 0; $noticeEnd--) {
            $noticeId = implode('-', array_slice($parts, 0, $noticeEnd));
            $version = $parts[$noticeEnd];

            if (! ctype_digit($version)) {
                continue;
            }

            $contract = $this->findContractByExternalIdentifierParts(
                $noticeId,
                $version,
                implode('-', array_slice($parts, $noticeEnd + 1)),
                false,
            );

            if ($contract !== null) {
                return $contract;
            }
        }

        for ($noticeEnd = count($parts) - 1; $noticeEnd > 0; $noticeEnd--) {
            $contract = $this->findContractByExternalIdentifierParts(
                implode('-', array_slice($parts, 0, $noticeEnd)),
                implode('-', array_slice($parts, $noticeEnd)),
                null,
                false,
            );

            if ($contract !== null) {
                return $contract;
            }
        }

        abort(404);
    }

    public function getKpis(SettledContractKpiFilters $filters): SettledContractKpiData
    {
        $payload = $this->rememberVersioned(
            $this->versionedCacheKeyFor(
                'settled-contract:kpi:' . now()->format('Y-m-d'),
                ['buyer_id' => $filters->buyerId],
            ),
            26 * 60 * 60,
            function () use ($filters): array {
                $contracts = $this->contractStats($filters->buyerId);
                $coverage = $this->coverageStats($filters->buyerId);
                $reach = $this->reachStats($filters->buyerId);
                $monthly = $this->monthlyTrend($filters->buyerId);

                return [
                    'contracts' => [
                        'total' => $contracts->total,
                        'last30' => $contracts->last30,
                        'previous30' => $contracts->previous30,
                        'changePct' => $contracts->changePct,
                        'latestConclusion' => $contracts->latestConclusion,
                    ],
                    'coverage' => [
                        'withUrl' => $coverage->withUrl,
                        'withUrlPct' => $coverage->withUrlPct,
                        'withTenders' => $coverage->withTenders,
                        'withTendersPct' => $coverage->withTendersPct,
                        'withTenderRefs' => $coverage->withTenderRefs,
                    ],
                    'reach' => [
                        'notices' => $reach->notices,
                        'buyers' => $reach->buyers,
                    ],
                    'monthly' => array_map(
                        static fn(SettledContractMonthlyData $item): array => [
                            'month' => $item->month,
                            'total' => $item->total,
                        ],
                        $monthly,
                    ),
                ];
            },
            true,
        );

        return new SettledContractKpiData(
            contracts: new SettledContractContractStatsData(
                total: (int) $payload['contracts']['total'],
                last30: (int) $payload['contracts']['last30'],
                previous30: (int) $payload['contracts']['previous30'],
                changePct: $payload['contracts']['changePct'] === null
                    ? null
                    : (float) $payload['contracts']['changePct'],
                latestConclusion: $payload['contracts']['latestConclusion'] === null
                    ? null
                    : (string) $payload['contracts']['latestConclusion'],
            ),
            coverage: new SettledContractCoverageData(
                withUrl: (int) $payload['coverage']['withUrl'],
                withUrlPct: (float) $payload['coverage']['withUrlPct'],
                withTenders: (int) $payload['coverage']['withTenders'],
                withTendersPct: (float) $payload['coverage']['withTendersPct'],
                withTenderRefs: (int) $payload['coverage']['withTenderRefs'],
            ),
            reach: new SettledContractReachData(
                notices: (int) $payload['reach']['notices'],
                buyers: (int) $payload['reach']['buyers'],
            ),
            monthly: array_map(
                static fn(array $item): SettledContractMonthlyData => new SettledContractMonthlyData(
                    month: (string) $item['month'],
                    total: (int) $item['total'],
                ),
                $payload['monthly'],
            ),
        );
    }

    private function findContractByExternalIdentifierParts(
        string $noticeId,
        string $versionOrContractRef,
        ?string $contractRef,
        bool $failOnMissing = true,
    ): ?SettledContract {
        $query = SettledContract::query()
            ->where('notice_id', $noticeId)
            ->whereHas('notice', function (Builder $query) use ($noticeId, $versionOrContractRef, $contractRef): void {
                $query->where('notice_id', $noticeId);

                if ($contractRef === null) {
                    $query->current();
                } else {
                    if (! ctype_digit($versionOrContractRef)) {
                        abort(404);
                    }

                    $query->where('notice_version', (int) $versionOrContractRef);
                }
            })
            ->where('contract_ref', $contractRef ?? $versionOrContractRef);

        return $failOnMissing ? $query->firstOrFail() : $query->first();
    }

    /** @param Builder<SettledContract> $query */
    private function applyProcedureFilters(Builder $query, SettledContractFilters $filters): void
    {
        if (! $filters->contractTypes && ! $filters->procedureTypes && $filters->cpv === null && $filters->nuts === null) {
            return;
        }

        $query->whereHas('notice.procedure', function (Builder $q) use ($filters): void {
            $q->when($filters->contractTypes, fn(Builder $w, array $codes) => $w->whereIn('contract_type', $codes))
                ->when($filters->procedureTypes, fn(Builder $w, array $codes) => $w->whereIn('procedure_type', $codes))
                ->when($filters->cpv, fn(Builder $w, string $cpv) => $w->where('main_cpv', 'like', $cpv . '%'))
                ->when($filters->nuts, fn(Builder $w, string $nuts) => $w->where('nuts_code', 'like', $nuts . '%'));
        });
    }

    /** @param Builder<SettledContract> $query */
    private function applyTenderFilters(Builder $query, SettledContractFilters $filters): void
    {
        if ($filters->supplierId !== null) {
            $query->whereHas(
                'tenders.organizations',
                fn(Builder $q) => $q->where('organizations.id', $filters->supplierId),
            );
        }

        if ($filters->valueFrom !== null || $filters->valueTo !== null) {
            $query->whereIn('settled_contracts.id', $this->contractIdsByValue($filters->valueFrom, $filters->valueTo));
        }

        if ($filters->singleBid === true) {
            $query->whereHas('tenders', fn(Builder $q) => $q->whereExists(
                LotResult::query()
                    ->whereColumn('lot_results.lot_id', 'lot_tenders.lot_id')
                    ->whereColumn('lot_results.notice_record_id', 'lot_tenders.notice_record_id')
                    ->whereHas('totalTendersStat', fn(Builder $stat) => $stat->where('count', 1)),
            ));
        }
    }

    private function contractIdsByValue(?float $from, ?float $to): QueryBuilder
    {
        return DB::table('settled_contract_tenders')
            ->join('lot_tenders', 'lot_tenders.id', '=', 'settled_contract_tenders.lot_tender_id')
            ->select('settled_contract_tenders.settled_contract_id')
            ->groupBy('settled_contract_tenders.settled_contract_id')
            ->havingRaw("BOOL_AND(COALESCE(lot_tenders.tender_currency, '') = 'EUR')")
            ->havingRaw('COUNT(*) = COUNT(lot_tenders.tender_value)')
            ->when($from !== null, fn(QueryBuilder $q) => $q->havingRaw('SUM(lot_tenders.tender_value) >= ?', [$from]))
            ->when($to !== null, fn(QueryBuilder $q) => $q->havingRaw('SUM(lot_tenders.tender_value) <= ?', [$to]));
    }

    /** @return Builder<SettledContract> */
    private function baseQuery(?int $buyerId): Builder
    {
        return SettledContract::query()
            ->current()
            ->when(
                $buyerId,
                fn(Builder $q, int $id) => $q->forBuyer($id),
            );
    }

    private function contractStats(?int $buyerId): SettledContractContractStatsData
    {
        $now = now();

        $last30 = $this->baseQuery($buyerId)->concludedBetween($now->copy()->subDays(30))->count();
        $prev30 = $this->baseQuery($buyerId)
            ->concludedBetween($now->copy()->subDays(60), $now->copy()->subDays(30))
            ->count();

        return new SettledContractContractStatsData(
            total: $this->baseQuery($buyerId)->count(),
            last30: $last30,
            previous30: $prev30,
            changePct: $prev30 > 0 ? round(($last30 - $prev30) / $prev30 * 100, 1) : null,
            latestConclusion: $this->baseQuery($buyerId)->max('conclusion_date'),
        );
    }

    private function coverageStats(?int $buyerId): SettledContractCoverageData
    {
        $total = $this->baseQuery($buyerId)->count();
        $withUrl = $this->baseQuery($buyerId)->withContractUrl()->count();
        $withTenders = $this->baseQuery($buyerId)->has('tenders')->count();

        return new SettledContractCoverageData(
            withUrl: $withUrl,
            withUrlPct: $total > 0 ? round($withUrl / $total * 100, 1) : 0.0,
            withTenders: $withTenders,
            withTendersPct: $total > 0 ? round($withTenders / $total * 100, 1) : 0.0,
            withTenderRefs: $this->baseQuery($buyerId)->whereNotNull('tender_refs')->count(),
        );
    }

    private function reachStats(?int $buyerId): SettledContractReachData
    {
        return new SettledContractReachData(
            notices: $this->baseQuery($buyerId)->distinct()->count('notice_record_id'),
            buyers: Organization::query()
                ->whereHas('procedures.notices', fn(Builder $q) => $q->current()->has('settledContracts'))
                ->when($buyerId, fn(Builder $q, int $id) => $q->whereKey($id))
                ->count(),
        );
    }

    /**
     * @return array<int, SettledContractMonthlyData>
     */
    private function monthlyTrend(?int $buyerId): array
    {
        return $this->baseQuery($buyerId)
            ->where('conclusion_date', '>=', now()->subMonths(11)->startOfMonth())
            ->selectRaw("DATE_TRUNC('month', conclusion_date) AS month, COUNT(*) AS total")
            ->groupBy('month')
            ->orderBy('month')
            ->toBase()
            ->get()
            ->map(fn($row): SettledContractMonthlyData => new SettledContractMonthlyData(
                month: Carbon::parse($row->month)->format('Y-m'),
                total: (int) $row->total,
            ))
            ->values()
            ->all();
    }
}

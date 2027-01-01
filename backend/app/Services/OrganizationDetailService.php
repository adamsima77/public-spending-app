<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\OrganizationBidderSummaryData;
use App\DTOs\OrganizationBuyerStatsData;
use App\DTOs\OrganizationBuyerSummaryData;
use App\DTOs\OrganizationBuyerTimelineItemData;
use App\DTOs\OrganizationDetailData;
use App\DTOs\OrganizationRolesData;
use App\DTOs\OrganizationSummaryData;
use App\DTOs\OrganizationSupplierStatsData;
use App\DTOs\OrganizationSupplierSummaryData;
use App\DTOs\OrganizationSupplierTimelineItemData;
use App\DTOs\OrganizationTimelineData;
use App\DTOs\OrganizationTopCpvData;
use App\DTOs\OrganizationTopPartyData;
use App\Models\CpvCode;
use App\Models\LotSupplier;
use App\Models\LotTender;
use App\Models\Notice;
use App\Models\NoticeLot;
use App\Models\Organization;
use App\Models\Procedure;
use App\Models\SettledContract;
use App\Services\Cache\RemembersByVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrganizationDetailService
{
    use RemembersByVersion;

    private const DETAIL_RELATIONS = ['nutCode', 'companySize'];

    public function summary(OrganizationDetailData $data): OrganizationSummaryData
    {
        $org = $data->organization;
        $payload = $this->rememberVersioned(
            $this->versionedCacheKey('org:' . $org->id . ':summary'),
            18 * 60 * 60,
            function () use ($org): array {
                $procedures = Procedure::query()->where('buyer_id', $org->id);
                $proceduresCount = $procedures->clone()->count();
                $wonLotsCount = $this->wins($org)->distinct()->count('lot_id');
                $tendersCount = $this->bids($org)->count();
                $actualValue = (float) LotSupplier::query()
                    ->current()
                    ->where('winning_currency', 'EUR')
                    ->whereHas('lot.procedure', fn(Builder $q) => $q->where('buyer_id', $org->id))
                    ->sum('winning_amount');
                $awardedProceduresCount = $procedures->clone()
                    ->whereHas('lotSuppliers', fn(Builder $q) => (new LotSupplier())->scopeCurrent($q))
                    ->count();

                return [
                    'procedures_count' => $proceduresCount,
                    'won_lots_count' => $wonLotsCount,
                    'tenders_count' => $tendersCount,
                    'actual_value' => $actualValue,
                    'awarded_procedures_count' => $awardedProceduresCount,
                    'estimated_value' => (float) $procedures->clone()
                        ->where('currency', 'EUR')
                        ->sum('estimated_value'),
                    'total_won_value' => (float) $this->wins($org)
                        ->where('winning_currency', 'EUR')
                        ->sum('winning_amount'),
                    'lots_bid_on' => $this->bids($org)->distinct()->count('lot_id'),
                ];
            },
            true,
        );

        return new OrganizationSummaryData(
            organization: $org->load(self::DETAIL_RELATIONS),
            roles: new OrganizationRolesData(
                buyer: $payload['procedures_count'] > 0,
                supplier: $payload['won_lots_count'] > 0,
                bidder: $payload['tenders_count'] > 0,
            ),
            buyer: new OrganizationBuyerSummaryData(
                proceduresCount: (int) $payload['procedures_count'],
                awardedProceduresCount: (int) $payload['awarded_procedures_count'],
                totalEstimatedValueEur: (float) $payload['estimated_value'],
                totalActualValueEur: (float) $payload['actual_value'],
            ),
            supplier: new OrganizationSupplierSummaryData(
                wonLotsCount: (int) $payload['won_lots_count'],
                totalWonValueEur: (float) $payload['total_won_value'],
            ),
            bidder: new OrganizationBidderSummaryData(
                tendersCount: (int) $payload['tenders_count'],
                lotsBidOn: (int) $payload['lots_bid_on'],
            ),
        );
    }

    /** @return LengthAwarePaginator<int, Procedure> */
    public function procedures(OrganizationDetailData $data): LengthAwarePaginator
    {
        $org = $data->organization;

        $query = Procedure::query()
            ->where('buyer_id', $org->id)
            ->with([
                'procedureType',
                'contractNature',
                'cpvCode',
                'nutCode',
                'noticeLots' => fn($q) => $q
                    ->with(['cpvCode', 'durationUnit', 'awardCriterionType'])
                    ->withSum(
                        ['lotSuppliers' => fn($query) => $query->current()->where('winning_currency', 'EUR')],
                        'winning_amount',
                    )
                    ->orderBy('id'),
                'notices' => fn($q) => $q
                    ->current()
                    ->with(['noticeType', 'formType'])
                    ->orderByDesc('published_at'),
            ])
            ->withSum(
                ['lotSuppliers' => fn($query) => $query->current()->where('winning_currency', 'EUR')],
                'winning_amount',
            )
            ->latest('id');

        return $this->rememberPaginatorIds(
            $this->versionedCacheKey('org:' . $org->id . ':procedures:' . $data->perPage . ':' . $data->page),
            6 * 60 * 60,
            $data->perPage,
            $data->page,
            fn(): array => $this->loadPageIdsAndTotal($query, $data->perPage, $data->page),
            fn(array $ids) => (clone $query)->whereKey($ids)->get(),
        );
    }

    public function buyerStats(OrganizationDetailData $data): OrganizationBuyerStatsData
    {
        $org = $data->organization;

        $payload = $this->rememberVersioned(
            $this->versionedCacheKey('org:' . $org->id . ':buyer-stats'),
            18 * 60 * 60,
            function () use ($org): array {
                $topSuppliers = $this->topParties(
                    LotSupplier::query()
                        ->current()
                        ->join('notice_lots', 'notice_lots.id', '=', 'lot_suppliers.lot_id')
                        ->join('procedures', 'procedures.id', '=', 'notice_lots.procedure_id')
                        ->where('procedures.buyer_id', $org->id),
                    'lot_suppliers.organization_id',
                );
                $topCpv = $this->topCpv(
                    NoticeLot::query()
                        ->join('procedures', 'procedures.id', '=', 'notice_lots.procedure_id')
                        ->where('procedures.buyer_id', $org->id),
                    'notice_lots.main_cpv',
                    'notice_lots.id',
                );

                return [
                    'top_suppliers' => $this->partyItemsToScalars($topSuppliers),
                    'top_cpv' => $this->cpvItemsToScalars($topCpv),
                ];
            },
            true,
        );

        return new OrganizationBuyerStatsData(
            topSuppliers: $this->partyItemsFromScalars($payload['top_suppliers']),
            topCpv: $this->cpvItemsFromScalars($payload['top_cpv']),
        );
    }

    /** @return LengthAwarePaginator<int, NoticeLot> */
    public function wonLots(OrganizationDetailData $data): LengthAwarePaginator
    {
        $org = $data->organization;

        $query = $org->suppliedLots()
            ->whereIn('lot_suppliers.notice_record_id', Notice::query()->current()->select('id'))
            ->with([
                'procedure.buyer:id,name',
                'cpvCode',
                'nutCode',
                'awardCriterionType',
                'durationUnit',
                'tenders' => fn($query) => $query
                    ->withIsWinner()
                    ->orderByDesc('notice_record_id')
                    ->orderByDesc('is_winner')
                    ->orderBy('rank')
                    ->with([
                        'organizations:id,name,cin,town,country',
                        'subcontractingApplicability',
                        'notice.noticeType',
                        'notice.formType',
                    ]),
                'lotResults' => fn($query) => $query
                    ->orderByDesc('notice_record_id')
                    ->with(['awardOutcome', 'nonAwardReason', 'notice.noticeType', 'notice.formType']),
            ])
            ->orderByPivot('id', 'desc');

        return $this->rememberPaginatorIds(
            $this->versionedCacheKey('org:' . $org->id . ':wonlots:' . $data->perPage . ':' . $data->page),
            6 * 60 * 60,
            $data->perPage,
            $data->page,
            fn(): array => $this->loadPageIdsAndTotal(
                $query->getQuery(),
                $data->perPage,
                $data->page,
            ),
            fn(array $ids) => (clone $query)->whereKey($ids)->get(),
        );
    }

    public function supplierStats(OrganizationDetailData $data): OrganizationSupplierStatsData
    {
        $org = $data->organization;

        $payload = $this->rememberVersioned(
            $this->versionedCacheKey('org:' . $org->id . ':supplier-stats'),
            18 * 60 * 60,
            function () use ($org): array {
                $topBuyers = $this->topParties(
                    $this->wins($org)
                        ->join('notice_lots', 'notice_lots.id', '=', 'lot_suppliers.lot_id')
                        ->join('procedures', 'procedures.id', '=', 'notice_lots.procedure_id'),
                    'procedures.buyer_id',
                );
                $topCpv = $this->topCpv(
                    $this->wins($org)
                        ->join('notice_lots', 'notice_lots.id', '=', 'lot_suppliers.lot_id'),
                    'notice_lots.main_cpv',
                    'lot_suppliers.lot_id',
                );

                return [
                    'top_buyers' => $this->partyItemsToScalars($topBuyers),
                    'top_cpv' => $this->cpvItemsToScalars($topCpv),
                ];
            },
            true,
        );

        return new OrganizationSupplierStatsData(
            topBuyers: $this->partyItemsFromScalars($payload['top_buyers']),
            topCpv: $this->cpvItemsFromScalars($payload['top_cpv']),
        );
    }

    /** @return LengthAwarePaginator<int, LotTender> */
    public function tenders(OrganizationDetailData $data): LengthAwarePaginator
    {
        $org = $data->organization;

        $query = $this->bids($org)
            ->with([
                'lot:id,title,lot_reference,procedure_id,estimated_value,estimated_currency',
                'lot.procedure:id,title,buyer_id,procedure_identifier',
                'lot.procedure.buyer:id,name',
                'notice:id,notice_id,notice_version',
            ])
            ->select('lot_tenders.*')
            ->addSelect([
                'won' => LotSupplier::query()
                    ->current()
                    ->select('lot_suppliers.lot_id')
                    ->where('lot_suppliers.organization_id', $org->id)
                    ->whereColumn('lot_suppliers.lot_id', 'lot_tenders.lot_id')
                    ->limit(1),
            ])
            ->withCasts(['won' => 'boolean'])
            ->latest('lot_tenders.id');

        return $this->rememberPaginatorIds(
            $this->versionedCacheKey('org:' . $org->id . ':tenders:' . $data->perPage . ':' . $data->page),
            6 * 60 * 60,
            $data->perPage,
            $data->page,
            fn(): array => $this->loadPageIdsAndTotal($query, $data->perPage, $data->page),
            fn(array $ids) => (clone $query)->whereKey($ids)->get(),
        );
    }

    /** @return LengthAwarePaginator<int, SettledContract> */
    public function contracts(OrganizationDetailData $data): LengthAwarePaginator
    {
        $org = $data->organization;
        $role = trim($data->role);

        $query = SettledContract::query()
            ->current()
            ->when(
                $role === 'buyer',
                fn(Builder $q) => $q->forBuyer($org->id),
                fn(Builder $q) => $q->whereHas(
                    'tenders.organizations',
                    fn(Builder $o) => $o->whereKey($org->id),
                ),
            )
            ->with([
                'notice:id,notice_id,notice_version,procedure_id,published_at,notice_type',
                'notice.procedure:id,title,buyer_id,procedure_identifier',
                'notice.procedure.buyer:id,name',
                'tenders:id,lot_id,tender_ref,tender_value,tender_currency',
                'tenders.lot:id,title,lot_reference',
                'tenders.organizations:id,name,cin',
            ])
            ->orderByDesc('conclusion_date');

        return $this->rememberPaginatorIds(
            $this->versionedCacheKeyFor(
                'org:' . $org->id . ':contracts',
                [
                    'role' => $role,
                    'per_page' => $data->perPage,
                    'page' => $data->page,
                ],
            ),
            6 * 60 * 60,
            $data->perPage,
            $data->page,
            fn(): array => $this->loadPageIdsAndTotal($query, $data->perPage, $data->page),
            fn(array $ids) => (clone $query)->whereKey($ids)->get(),
        );
    }

    public function timeline(OrganizationDetailData $data): OrganizationTimelineData
    {
        $org = $data->organization;

        $payload = $this->rememberVersioned(
            $this->versionedCacheKey('org:' . $org->id . ':timeline'),
            18 * 60 * 60,
            fn(): array => $this->timelineToScalars($org),
            true,
        );

        return $this->timelineFromScalars($payload);
    }

    /**
     * @return array{
     *     as_buyer: list<array{year: int, procedures_count: int, estimated_value: float, awarded_value: float}>,
     *     as_supplier: list<array{year: int, won_lots_count: int, won_value: float}>
     * }
     */
    private function timelineToScalars(Organization $org): array
    {
        $procedureYears = Notice::query()
            ->current()
            ->whereNotNull('published_at')
            ->whereHas('procedure', fn(Builder $q) => $q->where('buyer_id', $org->id))
            ->select('procedure_id')
            ->selectRaw('extract(year from published_at)::int as year')
            ->distinct();

        $procedureRows = DB::query()
            ->fromSub($procedureYears, 'py')
            ->join('procedures', 'procedures.id', '=', 'py.procedure_id')
            ->groupBy('py.year')
            ->select('py.year')
            ->selectRaw('count(*) as procedures_count')
            ->selectRaw("coalesce(sum(case when procedures.currency = 'EUR' then procedures.estimated_value end), 0) as estimated_value")
            ->get()
            ->keyBy('year');

        $awardedByYear = Notice::query()
            ->current()
            ->whereNotNull('notices.published_at')
            ->join('procedures', 'procedures.id', '=', 'notices.procedure_id')
            ->join('lot_suppliers', 'lot_suppliers.notice_record_id', '=', 'notices.id')
            ->where('procedures.buyer_id', $org->id)
            ->where('lot_suppliers.winning_currency', 'EUR')
            ->selectRaw('extract(year from notices.published_at)::int as year')
            ->selectRaw('sum(lot_suppliers.winning_amount) as awarded_value')
            ->groupBy('year')
            ->toBase()
            ->pluck('awarded_value', 'year');

        $asBuyer = $procedureRows->keys()
            ->merge($awardedByYear->keys())
            ->unique()
            ->sort()
            ->map(fn(int|string $year) => new OrganizationBuyerTimelineItemData(
                year: (int) $year,
                proceduresCount: (int) ($procedureRows[$year]->procedures_count ?? 0),
                estimatedValue: (float) ($procedureRows[$year]->estimated_value ?? 0),
                awardedValue: (float) ($awardedByYear[$year] ?? 0),
            ))
            ->values();

        $asSupplier = $this->wins($org)
            ->join('notices', 'notices.id', '=', 'lot_suppliers.notice_record_id')
            ->whereNotNull('notices.published_at')
            ->selectRaw('extract(year from notices.published_at)::int as year')
            ->selectRaw('count(distinct lot_suppliers.lot_id) as won_lots_count')
            ->selectRaw("coalesce(sum(case when lot_suppliers.winning_currency = 'EUR' then lot_suppliers.winning_amount end), 0) as won_value")
            ->groupBy('year')
            ->orderBy('year')
            ->toBase()
            ->get()
            ->map(fn(object $row) => new OrganizationSupplierTimelineItemData(
                year: (int) $row->year,
                wonLotsCount: (int) $row->won_lots_count,
                wonValue: (float) $row->won_value,
            ))
            ->values();

        return [
            'as_buyer' => array_values($asBuyer->map(static fn(OrganizationBuyerTimelineItemData $item): array => [
                'year' => $item->year,
                'procedures_count' => $item->proceduresCount,
                'estimated_value' => $item->estimatedValue,
                'awarded_value' => $item->awardedValue,
            ])->all()),
            'as_supplier' => array_values($asSupplier->map(static fn(OrganizationSupplierTimelineItemData $item): array => [
                'year' => $item->year,
                'won_lots_count' => $item->wonLotsCount,
                'won_value' => $item->wonValue,
            ])->all()),
        ];
    }

    /**
     * @param Collection<int, OrganizationTopPartyData> $items
     *
     * @return list<array{id: int, name: string|null, lots_count: int, total_value: float}>
     */
    private function partyItemsToScalars(Collection $items): array
    {
        return array_values($items->map(static fn(OrganizationTopPartyData $item): array => [
            'id' => $item->id,
            'name' => $item->name,
            'lots_count' => $item->lotsCount,
            'total_value' => $item->totalValue,
        ])->all());
    }

    /**
     * @param list<array{id: int, name: string|null, lots_count: int, total_value: float}> $items
     *
     * @return Collection<int, OrganizationTopPartyData>
     */
    private function partyItemsFromScalars(array $items): Collection
    {
        return collect($items)->map(static fn(array $item): OrganizationTopPartyData => new OrganizationTopPartyData(
            id: (int) $item['id'],
            name: $item['name'] === null ? null : (string) $item['name'],
            lotsCount: (int) $item['lots_count'],
            totalValue: (float) $item['total_value'],
        ));
    }

    /**
     * @param Collection<int, OrganizationTopCpvData> $items
     *
     * @return list<array{code: string, lots_count: int}>
     */
    private function cpvItemsToScalars(Collection $items): array
    {
        return array_values($items->map(static fn(OrganizationTopCpvData $item): array => [
            'code' => $item->code,
            'lots_count' => $item->lotsCount,
        ])->all());
    }

    /**
     * @param list<array{code: string, lots_count: int}> $items
     *
     * @return Collection<int, OrganizationTopCpvData>
     */
    private function cpvItemsFromScalars(array $items): Collection
    {
        $codes = array_column($items, 'code');
        $cpvCodes = CpvCode::query()->whereIn('code', $codes)->get()->keyBy('code');

        return collect($items)->map(static fn(array $item): OrganizationTopCpvData => new OrganizationTopCpvData(
            code: (string) $item['code'],
            cpv: $cpvCodes->get($item['code']),
            lotsCount: (int) $item['lots_count'],
        ));
    }

    /**
     * @param array{
     *     as_buyer: list<array{year: int, procedures_count: int, estimated_value: float, awarded_value: float}>,
     *     as_supplier: list<array{year: int, won_lots_count: int, won_value: float}>
     * } $payload
     */
    private function timelineFromScalars(array $payload): OrganizationTimelineData
    {
        return new OrganizationTimelineData(
            asBuyer: collect($payload['as_buyer'])
                ->map(static fn(array $item): OrganizationBuyerTimelineItemData => new OrganizationBuyerTimelineItemData(
                    year: (int) $item['year'],
                    proceduresCount: (int) $item['procedures_count'],
                    estimatedValue: (float) $item['estimated_value'],
                    awardedValue: (float) $item['awarded_value'],
                )),
            asSupplier: collect($payload['as_supplier'])
                ->map(static fn(array $item): OrganizationSupplierTimelineItemData => new OrganizationSupplierTimelineItemData(
                    year: (int) $item['year'],
                    wonLotsCount: (int) $item['won_lots_count'],
                    wonValue: (float) $item['won_value'],
                )),
        );
    }

    /** @return Builder<LotSupplier> */
    private function wins(Organization $org): Builder
    {
        return LotSupplier::query()
            ->where('organization_id', $org->id)
            ->current();
    }

    /** @return Builder<LotTender> */
    private function bids(Organization $org): Builder
    {
        return LotTender::query()
            ->whereHas('organizations', fn(Builder $q) => $q->whereKey($org->id))
            ->whereHas('notice', fn(Builder $q) => $q->current());
    }

    /**
     * @param Builder<LotSupplier> $lotSuppliers query on lot_suppliers already joined with notice_lots/procedures as needed
     * @param string $partyColumn column holding the organization id to group by
     *
     * @return Collection<int, OrganizationTopPartyData>
     */
    private function topParties(Builder $lotSuppliers, string $partyColumn): Collection
    {
        return $lotSuppliers
            ->join('organizations', 'organizations.id', '=', $partyColumn)
            ->where('lot_suppliers.winning_currency', 'EUR')
            ->groupBy('organizations.id', 'organizations.name')
            ->select('organizations.id', 'organizations.name')
            ->selectRaw('count(distinct lot_suppliers.lot_id) as lots_count')
            ->selectRaw('sum(lot_suppliers.winning_amount) as total_value')
            ->orderByDesc('total_value')
            ->limit(10)
            ->toBase()
            ->get()
            ->map(fn(object $row) => new OrganizationTopPartyData(
                id: (int) $row->id,
                name: $row->name === null ? null : (string) $row->name,
                lotsCount: (int) $row->lots_count,
                totalValue: (float) $row->total_value,
            ))
            ->values();
    }

    /**
     * @template TModel of NoticeLot|LotSupplier
     *
     * @param Builder<TModel> $lots
     *
     * @return Collection<int, OrganizationTopCpvData>
     */
    private function topCpv(Builder $lots, string $cpvColumn, string $lotColumn): Collection
    {
        $countExpression = match ($lotColumn) {
            'notice_lots.id' => 'count(distinct notice_lots.id) as lots_count',
            'lot_suppliers.lot_id' => 'count(distinct lot_suppliers.lot_id) as lots_count',
            default => throw new InvalidArgumentException('Unsupported lot count column.'),
        };

        $counts = $lots
            ->whereNotNull($cpvColumn)
            ->groupBy($cpvColumn)
            ->select($cpvColumn . ' as code')
            ->selectRaw($countExpression)
            ->orderByDesc('lots_count')
            ->orderBy('code')
            ->limit(10)
            ->toBase()
            ->get();

        $codes = $counts->map(static fn(object $row): string => (string) $row->code)->all();
        $names = CpvCode::query()
            ->whereIn('code', $codes)
            ->get()
            ->keyBy('code');

        return $counts->map(fn(object $row) => new OrganizationTopCpvData(
            code: (string) $row->code,
            cpv: $names->get($row->code),
            lotsCount: (int) $row->lots_count,
        ))->values();
    }
}

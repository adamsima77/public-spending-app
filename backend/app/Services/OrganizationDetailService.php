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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrganizationDetailService
{
    private const DETAIL_RELATIONS = ['nutCode', 'companySize'];

    public function summary(OrganizationDetailData $data): OrganizationSummaryData
    {
        $org = $data->organization;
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
            ->whereHas('lotSuppliers', fn(Builder $q) => $q->current())
            ->count();

        return new OrganizationSummaryData(
            organization: $org->load(self::DETAIL_RELATIONS),
            roles: new OrganizationRolesData(
                buyer: $proceduresCount > 0,
                supplier: $wonLotsCount > 0,
                bidder: $tendersCount > 0,
            ),
            buyer: new OrganizationBuyerSummaryData(
                proceduresCount: $proceduresCount,
                awardedProceduresCount: $awardedProceduresCount,
                totalEstimatedValueEur: (float) $procedures->clone()
                    ->where('currency', 'EUR')
                    ->sum('estimated_value'),
                totalActualValueEur: $actualValue,
            ),
            supplier: new OrganizationSupplierSummaryData(
                wonLotsCount: $wonLotsCount,
                totalWonValueEur: (float) $this->wins($org)
                    ->where('winning_currency', 'EUR')
                    ->sum('winning_amount'),
            ),
            bidder: new OrganizationBidderSummaryData(
                tendersCount: $tendersCount,
                lotsBidOn: $this->bids($org)->distinct()->count('lot_id'),
            ),
        );
    }

    /** @return LengthAwarePaginator<int, Procedure> */
    public function procedures(OrganizationDetailData $data): LengthAwarePaginator
    {
        $org = $data->organization;

        return Procedure::query()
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
            ->latest('id')
            ->paginate($data->perPage, ['*'], 'page', $data->page);
    }

    public function buyerStats(OrganizationDetailData $data): OrganizationBuyerStatsData
    {
        $org = $data->organization;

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

        return new OrganizationBuyerStatsData(
            topSuppliers: $topSuppliers,
            topCpv: $topCpv,
        );
    }

    /** @return LengthAwarePaginator<int, NoticeLot> */
    public function wonLots(OrganizationDetailData $data): LengthAwarePaginator
    {
        $org = $data->organization;

        return $org->suppliedLots()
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
            ->orderByPivot('id', 'desc')
            ->paginate($data->perPage, ['*'], 'page', $data->page);
    }

    public function supplierStats(OrganizationDetailData $data): OrganizationSupplierStatsData
    {
        $org = $data->organization;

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

        return new OrganizationSupplierStatsData(
            topBuyers: $topBuyers,
            topCpv: $topCpv,
        );
    }

    /** @return LengthAwarePaginator<int, LotTender> */
    public function tenders(OrganizationDetailData $data): LengthAwarePaginator
    {
        $org = $data->organization;

        return $this->bids($org)
            ->with([
                'lot:id,title,procedure_id,estimated_value,estimated_currency',
                'lot.procedure:id,title,buyer_id',
                'lot.procedure.buyer:id,name',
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
            ->latest('lot_tenders.id')
            ->paginate($data->perPage, ['*'], 'page', $data->page);
    }

    /** @return LengthAwarePaginator<int, SettledContract> */
    public function contracts(OrganizationDetailData $data): LengthAwarePaginator
    {
        $org = $data->organization;

        return SettledContract::query()
            ->current()
            ->when(
                $data->role === 'buyer',
                fn(Builder $q) => $q->forBuyer($org->id),
                fn(Builder $q) => $q->whereHas(
                    'tenders.organizations',
                    fn(Builder $o) => $o->whereKey($org->id),
                ),
            )
            ->with([
                'notice:id,notice_id,procedure_id,published_at,notice_type',
                'notice.procedure:id,title,buyer_id',
                'notice.procedure.buyer:id,name',
                'tenders:id,lot_id,tender_ref,tender_value,tender_currency',
                'tenders.lot:id,title,lot_reference',
                'tenders.organizations:id,name,cin',
            ])
            ->orderByDesc('conclusion_date')
            ->paginate($data->perPage, ['*'], 'page', $data->page);
    }

    public function timeline(OrganizationDetailData $data): OrganizationTimelineData
    {
        $org = $data->organization;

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
            ->get()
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

        return new OrganizationTimelineData(
            asBuyer: $asBuyer,
            asSupplier: $asSupplier,
        );
    }

    private function wins(Organization $org): Builder
    {
        return LotSupplier::query()
            ->where('organization_id', $org->id)
            ->current();
    }

    private function bids(Organization $org): Builder
    {
        return LotTender::query()
            ->whereHas('organizations', fn(Builder $q) => $q->whereKey($org->id))
            ->whereHas('notice', fn(Builder $q) => $q->current());
    }

    /**
     * @param Builder $lotSuppliers query on lot_suppliers already joined with notice_lots/procedures as needed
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

    /** @return Collection<int, OrganizationTopCpvData> */
    private function topCpv(Builder $lots, string $cpvColumn, string $lotColumn): Collection
    {
        $wrappedLot = $lots->getQuery()->getGrammar()->wrap($lotColumn);

        $counts = $lots
            ->whereNotNull($cpvColumn)
            ->groupBy($cpvColumn)
            ->select($cpvColumn . ' as code')
            ->selectRaw("count(distinct {$wrappedLot}) as lots_count")
            ->orderByDesc('lots_count')
            ->orderBy('code')
            ->limit(10)
            ->toBase()
            ->get();

        $names = CpvCode::query()
            ->whereIn('code', $counts->pluck('code'))
            ->get()
            ->keyBy('code');

        return $counts->map(fn(object $row) => new OrganizationTopCpvData(
            code: (string) $row->code,
            cpv: $names->get($row->code),
            lotsCount: (int) $row->lots_count,
        ))->values();
    }
}

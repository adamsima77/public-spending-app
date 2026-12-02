<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\OrganizationDetailData;
use App\Models\CpvCode;
use App\Models\LotSupplier;
use App\Models\LotTender;
use App\Models\Notice;
use App\Models\NoticeLot;
use App\Models\Organization;
use App\Models\Procedure;
use App\Models\SettledContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class OrganizationDetailService
{
    public function summary(OrganizationDetailData $data): array
    {
        $org = $this->organization($data);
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

        return [
            'organization' => $org->load(['nutCode', 'companySize']),
            'roles' => [
                'buyer' => $proceduresCount > 0,
                'supplier' => $wonLotsCount > 0,
                'bidder' => $tendersCount > 0,
            ],
            'buyer' => [
                'procedures_count' => $proceduresCount,
                'awarded_procedures_count' => $awardedProceduresCount,
                'total_estimated_value_eur' => (float) $procedures->clone()
                    ->where('currency', 'EUR')
                    ->sum('estimated_value'),
                'total_actual_value_eur' => $actualValue,
            ],
            'supplier' => [
                'won_lots_count' => $wonLotsCount,
                'total_won_value_eur' => (float) $this->wins($org)
                    ->where('winning_currency', 'EUR')
                    ->sum('winning_amount'),
            ],
            'bidder' => [
                'tenders_count' => $tendersCount,
                'lots_bid_on' => $this->bids($org)->distinct()->count('lot_id'),
            ],
        ];
    }

    /** @return LengthAwarePaginator<int, Procedure> */
    public function procedures(OrganizationDetailData $data): LengthAwarePaginator
    {
        $org = $this->organization($data);

        return Procedure::query()
            ->where('buyer_id', $org->id)
            ->with([
                'procedureType',
                'contractNature',
                'cpvCode',
                'nutCode',
                'noticeLots' => fn($q) => $q
                    ->with(['cpvCode', 'durationUnit', 'awardCriterionType'])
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

    public function buyerStats(OrganizationDetailData $data): array
    {
        $org = $this->organization($data);

        $topSuppliers = LotSupplier::query()
            ->current()
            ->join('notice_lots', 'notice_lots.id', '=', 'lot_suppliers.lot_id')
            ->join('procedures', 'procedures.id', '=', 'notice_lots.procedure_id')
            ->join('organizations', 'organizations.id', '=', 'lot_suppliers.organization_id')
            ->where('procedures.buyer_id', $org->id)
            ->where('lot_suppliers.winning_currency', 'EUR')
            ->groupBy('organizations.id', 'organizations.name')
            ->select('organizations.id', 'organizations.name')
            ->selectRaw('count(distinct lot_suppliers.lot_id) as lots_count')
            ->selectRaw('sum(lot_suppliers.winning_amount) as total_value')
            ->orderByDesc('total_value')
            ->limit(10)
            ->toBase()
            ->get();

        $topCpv = $this->topCpv(
            NoticeLot::query()
                ->join('procedures', 'procedures.id', '=', 'notice_lots.procedure_id')
                ->where('procedures.buyer_id', $org->id),
            'notice_lots.main_cpv',
            'notice_lots.id',
        );

        return ['top_suppliers' => $topSuppliers, 'top_cpv' => $topCpv];
    }

    /** @return LengthAwarePaginator<int, NoticeLot> */
    public function wonLots(OrganizationDetailData $data): LengthAwarePaginator
    {
        $org = $this->organization($data);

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

    public function supplierStats(OrganizationDetailData $data): array
    {
        $org = $this->organization($data);

        $topBuyers = $this->wins($org)
            ->join('notice_lots', 'notice_lots.id', '=', 'lot_suppliers.lot_id')
            ->join('procedures', 'procedures.id', '=', 'notice_lots.procedure_id')
            ->join('organizations', 'organizations.id', '=', 'procedures.buyer_id')
            ->where('lot_suppliers.winning_currency', 'EUR')
            ->groupBy('organizations.id', 'organizations.name')
            ->select('organizations.id', 'organizations.name')
            ->selectRaw('count(distinct lot_suppliers.lot_id) as lots_count')
            ->selectRaw('sum(lot_suppliers.winning_amount) as total_value')
            ->orderByDesc('total_value')
            ->limit(10)
            ->toBase()
            ->get();

        $topCpv = $this->topCpv(
            $this->wins($org)
                ->join('notice_lots', 'notice_lots.id', '=', 'lot_suppliers.lot_id'),
            'notice_lots.main_cpv',
            'lot_suppliers.lot_id',
        );

        return ['top_buyers' => $topBuyers, 'top_cpv' => $topCpv];
    }

    /** @return LengthAwarePaginator<int, LotTender> */
    public function tenders(OrganizationDetailData $data): LengthAwarePaginator
    {
        $org = $this->organization($data);

        return $this->bids($org)
            ->with(['lot:id,title,procedure_id', 'lot.procedure:id,buyer_id', 'lot.procedure.buyer:id,name'])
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
        $org = $this->organization($data);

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
            ->with('notice.procedure.buyer:id,name')
            ->orderByDesc('conclusion_date')
            ->paginate($data->perPage, ['*'], 'page', $data->page);
    }

    public function timeline(OrganizationDetailData $data): array
    {
        $org = $this->organization($data);

        $asBuyer = Notice::query()
            ->current()
            ->whereNotNull('published_at')
            ->whereHas('procedure', fn(Builder $q) => $q->where('buyer_id', $org->id))
            ->with('procedure:id,estimated_value,currency')
            ->get(['id', 'procedure_id', 'published_at'])
            ->groupBy(fn(Notice $n) => $n->published_at->year)
            ->map(function (Collection $notices, int $year) {
                $procedures = $notices->unique('procedure_id')->pluck('procedure');

                return [
                    'year' => $year,
                    'procedures_count' => $procedures->count(),
                    'estimated_value' => (float) $procedures->where('currency', 'EUR')->sum('estimated_value'),
                ];
            })
            ->sortKeys()
            ->values();

        $asSupplier = $this->wins($org)
            ->with('notice:id,published_at')
            ->get()
            ->filter(fn(LotSupplier $w) => $w->notice?->published_at !== null)
            ->groupBy(fn(LotSupplier $w) => $w->notice->published_at->year)
            ->map(fn(Collection $wins, int $year) => [
                'year' => $year,
                'won_lots_count' => $wins->pluck('lot_id')->unique()->count(),
                'won_value' => (float) $wins->where('winning_currency', 'EUR')->sum('winning_amount'),
            ])
            ->sortKeys()
            ->values();

        return ['as_buyer' => $asBuyer, 'as_supplier' => $asSupplier];
    }

    private function organization(OrganizationDetailData $data): Organization
    {
        return Organization::query()->findOrFail($data->organizationId);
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

    /** @return Collection<int, array<string, mixed>> */
    private function topCpv(EloquentBuilder $lots, string $cpvColumn, string $lotColumn): Collection
    {
        $counts = $lots
            ->whereNotNull($cpvColumn)
            ->groupBy($cpvColumn)
            ->select($cpvColumn . ' as code')
            ->selectRaw("count(distinct {$lotColumn}) as lots_count")
            ->orderByDesc('lots_count')
            ->orderBy('code')
            ->limit(10)
            ->toBase()
            ->get();

        $names = CpvCode::query()
            ->whereIn('code', $counts->pluck('code'))
            ->get()
            ->keyBy('code');

        return $counts->map(fn($r) => [
            'code' => $r->code,
            'cpv' => $names->get($r->code),
            'lots_count' => (int) $r->lots_count,
        ])->values();
    }
}

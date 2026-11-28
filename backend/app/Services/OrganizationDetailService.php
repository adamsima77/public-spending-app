<?php

declare(strict_types=1);

namespace App\Services;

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

class OrganizationDetailService
{
    public function summary(Organization $org): array
    {
        $procedures = Procedure::query()->where('buyer_id', $org->id);

        return [
            'organization' => $org->load(['nutCode', 'companySize']),
            'roles' => [
                'buyer' => $procedures->clone()->exists(),
                'supplier' => $this->wins($org)->exists(),
                'bidder' => $this->bids($org)->exists(),
            ],
            'buyer' => [
                'procedures_count' => $procedures->clone()->count(),
                'total_estimated_value_eur' => (float) $procedures->clone()
                    ->where('currency', 'EUR')
                    ->sum('estimated_value'),
            ],
            'supplier' => [
                'won_lots_count' => $this->wins($org)->distinct()->count('lot_id'),
                'total_won_value_eur' => (float) $this->wins($org)
                    ->where('winning_currency', 'EUR')
                    ->sum('winning_amount'),
            ],
            'bidder' => [
                'tenders_count' => $this->bids($org)->count(),
                'lots_bid_on' => $this->bids($org)->distinct()->count('lot_id'),
            ],
        ];
    }

    /** @return LengthAwarePaginator<int, Procedure> */
    public function procedures(Organization $org, int $perPage): LengthAwarePaginator
    {
        return Procedure::query()
            ->where('buyer_id', $org->id)
            ->with(['procedureType', 'contractNature', 'cpvCode'])
            ->withCount('noticeLots')
            ->latest('id')
            ->paginate($perPage);
    }

    public function buyerStats(Organization $org): array
    {
        $lotsOfBuyer = fn(Builder $q) => $q
            ->whereHas('procedure', fn(Builder $p) => $p->where('buyer_id', $org->id))
            ->where('lot_suppliers.winning_currency', 'EUR')
            ->whereIn('lot_suppliers.notice_record_id', Notice::query()->current()->select('id'));

        $topSuppliers = Organization::query()
            ->select(['organizations.id', 'organizations.name'])
            ->whereHas('suppliedLots', $lotsOfBuyer)
            ->withCount(['suppliedLots as lots_count' => $lotsOfBuyer])
            ->withSum(['suppliedLots as total_value' => $lotsOfBuyer], 'lot_suppliers.winning_amount')
            ->orderByDesc('total_value')
            ->limit(10)
            ->get();

        $topCpv = $this->topCpv(
            NoticeLot::query()
                ->whereHas('procedure', fn(Builder $p) => $p->where('buyer_id', $org->id))
                ->pluck('main_cpv'),
        );

        return ['top_suppliers' => $topSuppliers, 'top_cpv' => $topCpv];
    }

    /** @return LengthAwarePaginator<int, NoticeLot> */
    public function wonLots(Organization $org, int $perPage): LengthAwarePaginator
    {
        return $org->suppliedLots()
            ->whereIn('lot_suppliers.notice_record_id', Notice::query()->current()->select('id'))
            ->with(['procedure.buyer:id,name', 'cpvCode'])
            ->orderByPivot('id', 'desc')
            ->paginate($perPage);
    }

    public function supplierStats(Organization $org): array
    {
        $topBuyers = $this->wins($org)
            ->where('winning_currency', 'EUR')
            ->with('lot.procedure.buyer:id,name')
            ->get()
            ->filter(fn(LotSupplier $w) => $w->lot?->procedure?->buyer !== null)
            ->groupBy(fn(LotSupplier $w) => $w->lot->procedure->buyer_id)
            ->map(fn(Collection $group) => [
                'id' => $group->first()->lot->procedure->buyer->id,
                'name' => $group->first()->lot->procedure->buyer->name,
                'lots_count' => $group->pluck('lot_id')->unique()->count(),
                'total_value' => (float) $group->sum('winning_amount'),
            ])
            ->sortByDesc('total_value')
            ->take(10)
            ->values();

        $topCpv = $this->topCpv(
            $org->suppliedLots()
                ->whereIn('lot_suppliers.notice_record_id', Notice::query()->current()->select('id'))
                ->pluck('notice_lots.main_cpv'),
        );

        return ['top_buyers' => $topBuyers, 'top_cpv' => $topCpv];
    }

    /** @return LengthAwarePaginator<int, LotTender> */
    public function tenders(Organization $org, int $perPage): LengthAwarePaginator
    {
        $tenders = $this->bids($org)
            ->with(['lot:id,title,procedure_id', 'lot.procedure:id,buyer_id', 'lot.procedure.buyer:id,name'])
            ->latest('id')
            ->paginate($perPage);

        $wonLotIds = $this->wins($org)
            ->whereIn('lot_id', $tenders->getCollection()->pluck('lot_id'))
            ->pluck('lot_id')
            ->flip();

        return $tenders->through(function (LotTender $tender) use ($wonLotIds) {
            $tender->setAttribute('won', $wonLotIds->has($tender->lot_id));

            return $tender;
        });
    }

    /** @return LengthAwarePaginator<int, SettledContract> */
    public function contracts(Organization $org, string $role, int $perPage): LengthAwarePaginator
    {
        return SettledContract::query()
            ->current()
            ->when(
                $role === 'buyer',
                fn(Builder $q) => $q->forBuyer($org->id),
                fn(Builder $q) => $q->whereHas(
                    'tenders.organizations',
                    fn(Builder $o) => $o->whereKey($org->id),
                ),
            )
            ->with('notice.procedure.buyer:id,name')
            ->orderByDesc('conclusion_date')
            ->paginate($perPage);
    }

    public function timeline(Organization $org): array
    {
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
     * @param Collection<int, string|null> $codes
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function topCpv(Collection $codes): Collection
    {
        $counts = $codes->filter()->countBy()->sortDesc()->take(10);

        $names = CpvCode::query()
            ->whereIn('code', $counts->keys())
            ->get()
            ->keyBy('code');

        return $counts->map(fn(int $count, string $code) => [
            'code' => $code,
            'cpv' => $names->get($code),
            'lots_count' => $count,
        ])->values();
    }
}

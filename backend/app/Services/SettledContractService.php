<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\SettledContractDetailData;
use App\DTOs\SettledContractFilters;
use App\DTOs\SettledContractKpiFilters;
use App\Models\Organization;
use App\Models\SettledContract;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class SettledContractService
{
    /** @return LengthAwarePaginator<int, SettledContract> */
    public function getSettledContracts(SettledContractFilters $filters): LengthAwarePaginator
    {
        $query = SettledContract::query()->with([
            'notice.procedure.buyer',
            'notice.formType',
            'notice.noticeType',
        ]);

        if ($filters->search !== null && $filters->search !== '') {
            $term = '%' . addcslashes($filters->search, '%_\\') . '%';

            $query->where(function (Builder $query) use ($term): void {
                $query->where('title', 'ilike', $term)
                    ->orWhere('contract_number', 'ilike', $term)
                    ->orWhere('contract_ref', 'ilike', $term)
                    ->orWhere('notice_id', 'ilike', $term);
            });
        }

        if ($filters->noticeId !== null) {
            $query->where('notice_id', $filters->noticeId);
        }

        if ($filters->procedureId !== null) {
            $query->forProcedure($filters->procedureId);
        }

        if ($filters->buyerId !== null) {
            $query->forBuyer($filters->buyerId);
        }

        if ($filters->conclusionFrom !== null) {
            $query->whereDate('conclusion_date', '>=', $filters->conclusionFrom);
        }

        if ($filters->conclusionTo !== null) {
            $query->whereDate('conclusion_date', '<=', $filters->conclusionTo);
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

        $sort = $filters->sort;
        $direction = $filters->direction === 'asc' ? 'asc' : 'desc';

        return $query
            ->orderBy($sort, $direction)
            ->orderByDesc('id')
            ->paginate(
                $filters->pagination->perPage,
                ['*'],
                'page',
                $filters->pagination->page,
            );
    }

    public function getSettledContract(SettledContractDetailData $data): SettledContract
    {
        return SettledContract::query()->findOrFail($data->settledContractId)->load([
            'notice.procedure.buyer',
            'notice.procedure.cpvCode',
            'notice.procedure.nutCode',
            'notice.procedure.procedureType',
            'notice.procedure.contractNature',
            'notice.formType',
            'notice.noticeType',
            'notice.legalBasis',
            'tenders',
        ]);
    }

    /** @return array<string, mixed> */
    public function getKpis(SettledContractKpiFilters $filters): array
    {
        $cacheFilters = $filters->buyerId === null ? [] : ['buyer_id' => $filters->buyerId];
        $key = 'settled_contracts.kpis.' . md5(json_encode($cacheFilters, JSON_THROW_ON_ERROR));

        return Cache::remember($key, now()->addMinutes(15), fn(): array => [
            'contracts' => $this->contractStats($filters->buyerId),
            'coverage' => $this->coverageStats($filters->buyerId),
            'reach' => $this->reachStats($filters->buyerId),
            'monthly' => $this->monthlyTrend($filters->buyerId),
        ]);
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

    private function contractStats(?int $buyerId): array
    {
        $now = now();

        $last30 = $this->baseQuery($buyerId)->concludedBetween($now->copy()->subDays(30))->count();
        $prev30 = $this->baseQuery($buyerId)
            ->concludedBetween($now->copy()->subDays(60), $now->copy()->subDays(30))
            ->count();

        return [
            'total' => $this->baseQuery($buyerId)->count(),
            'last_30' => $last30,
            'prev_30' => $prev30,
            'change_pct' => $prev30 > 0 ? round(($last30 - $prev30) / $prev30 * 100, 1) : null,
            'latest_conclusion' => $this->baseQuery($buyerId)->max('conclusion_date'),
        ];
    }

    private function coverageStats(?int $buyerId): array
    {
        $total = $this->baseQuery($buyerId)->count();
        $withUrl = $this->baseQuery($buyerId)->withContractUrl()->count();
        $withTenders = $this->baseQuery($buyerId)->has('tenders')->count();

        return [
            'with_url' => $withUrl,
            'with_url_pct' => $total > 0 ? round($withUrl / $total * 100, 1) : 0.0,
            'with_tenders' => $withTenders,
            'with_tenders_pct' => $total > 0 ? round($withTenders / $total * 100, 1) : 0.0,
            'with_tender_refs' => $this->baseQuery($buyerId)->whereNotNull('tender_refs')->count(),
        ];
    }

    private function reachStats(?int $buyerId): array
    {
        return [
            'notices' => $this->baseQuery($buyerId)->distinct()->count('notice_record_id'),
            'buyers' => Organization::query()
                ->whereHas('procedures.notices', fn(Builder $q) => $q->current()->has('settledContracts'))
                ->when($buyerId, fn(Builder $q, int $id) => $q->whereKey($id))
                ->count(),
        ];
    }

    /**
     * Contracts concluded per month for the last 12 months (PostgreSQL).
     *
     * @return list<array{month: string, total: int}>
     */
    private function monthlyTrend(?int $buyerId): array
    {
        return $this->baseQuery($buyerId)
            ->where('conclusion_date', '>=', now()->subMonths(11)->startOfMonth())
            ->selectRaw("DATE_TRUNC('month', conclusion_date) AS month, COUNT(*) AS total")
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->map(fn($row): array => [
                'month' => Carbon::parse($row->month)->format('Y-m'),
                'total' => (int) $row->total,
            ])
            ->all();
    }
}

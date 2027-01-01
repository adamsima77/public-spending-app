<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\NoticeFilters;
use App\DTOs\NoticeKpiCompetitionData;
use App\DTOs\NoticeKpiData;
use App\DTOs\NoticeKpiLotStatsData;
use App\DTOs\NoticeKpiNoticeStatsData;
use App\Models\LotResult;
use App\Models\LotResultSubmissionStat;
use App\Models\Notice;
use App\Models\NoticeLot;
use App\Services\Cache\RemembersByVersion;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class NoticeService
{
    use RemembersByVersion;

    public function getNoticeDetail(Notice $notice): Notice
    {
        // Detail graphs are cached at the HTTP/Resource layer, outside this service.
        return $notice->load($this->detailRelations());
    }

    public function resolveRouteIdentifier(string $identifier): Notice
    {
        if (ctype_digit($identifier)) {
            return Notice::query()->findOrFail((int) $identifier);
        }

        if (str_contains($identifier, '~')) {
            [$noticeId, $version] = array_pad(explode('~', $identifier, 2), 2, null);
        } elseif (preg_match('/^(.*)-(\d+)$/', $identifier, $matches)) {
            [, $noticeId, $version] = $matches;
        } else {
            abort(404);
        }

        if ($version === null || ! ctype_digit($version)) {
            abort(404);
        }

        return Notice::query()
            ->where('notice_id', $noticeId)
            ->where('notice_version', (int) $version)
            ->firstOrFail();
    }

    /** @return LengthAwarePaginator<int, Notice> */
    public function getNotices(NoticeFilters $filters): LengthAwarePaginator
    {
        $query = Notice::query()->with([
            'procedure.buyer',
            'procedure.cpvCode',
            'procedure.nutCode',
            'procedure.procedureType',
            'procedure.contractNature',
            'formType',
            'noticeType',
            'legalBasis',
        ]);

        if ($filters->search !== null) {
            $query->where(function (Builder $query) use ($filters): void {
                $query->where('notice_id', 'like', '%' . $filters->search . '%')
                    ->orWhere('title', 'like', '%' . $filters->search . '%');
            });
        }

        $noticeTypes = $this->normalizeFilterStrings($filters->noticeTypes);
        $formTypes = $this->normalizeFilterStrings($filters->formTypes);
        $publishedFrom = $this->normalizeFilterString($filters->publishedFrom);
        $publishedTo = $this->normalizeFilterString($filters->publishedTo);

        foreach ([
            'notice_type' => $noticeTypes,
            'form_type' => $formTypes,
        ] as $field => $values) {
            if ($values !== null && $values !== []) {
                $query->whereIn($field, $values);
            }
        }

        if ($filters->procedureId !== null) {
            $query->where('procedure_id', $filters->procedureId);
        }

        if ($filters->isLatest !== null) {
            $query->where('is_latest', $filters->isLatest);
        }

        if ($publishedFrom !== null) {
            $query->whereDate('published_at', '>=', $publishedFrom);
        }

        if ($publishedTo !== null) {
            $query->whereDate('published_at', '<=', $publishedTo);
        }

        $this->applyAdvancedFilters($query, $filters);

        $sort = $filters->sort;
        $direction = $filters->direction === 'asc' ? 'asc' : 'desc';

        $allowedSorts = ['created_at', 'published_at', 'notice_id', 'notice_type', 'form_type', 'procedure_id', 'is_latest', 'title', 'issue_date'];
        $sort = in_array($sort, $allowedSorts, true) ? $sort : 'created_at';
        $query->orderBy($sort, $direction)->orderByDesc('id');

        if ($filters->search !== null) {
            return $query->paginate(
                $filters->pagination->perPage,
                ['*'],
                'page',
                $filters->pagination->page,
            );
        }

        $key = $this->versionedCacheKeyFor('notice:list', [
            'notice_types' => $noticeTypes,
            'form_types' => $formTypes,
            'procedure_id' => $filters->procedureId,
            'is_latest' => $filters->isLatest,
            'published_from' => $publishedFrom,
            'published_to' => $publishedTo,
            'sort' => $sort,
            'direction' => $direction,
            'page' => $filters->pagination->page,
            'per_page' => $filters->pagination->perPage,
            'cpv' => $filters->cpv,
            'nuts' => $filters->nuts,
            'contract_types' => $filters->contractTypes,
            'procedure_types' => $filters->procedureTypes,
            'value_from' => $filters->valueFrom,
            'value_to' => $filters->valueTo,
            'buyer_id' => $filters->buyerId,
            'supplier_id' => $filters->supplierId,
            'eu_funded' => $filters->euFunded,
            'single_bid' => $filters->singleBid,
            'has_contract' => $filters->hasContract,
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

    public function getKpis(): NoticeKpiData
    {
        $date = now()->format('Y-m-d');
        $payload = $this->rememberVersioned(
            $this->versionedCacheKey('notice:kpi:' . $date),
            26 * 60 * 60,
            function (): array {
                $notices = $this->noticeStats();
                $lots = $this->lotStats();
                $competition = $this->competitionStats();

                return [
                    'notices' => [
                        'total' => $notices->total,
                        'last30' => $notices->last30,
                        'previous30' => $notices->previous30,
                    ],
                    'lots' => [
                        'lots' => $lots->lots,
                        'totalValue' => $lots->totalValue,
                        'withOutcome' => $lots->withOutcome,
                        'awarded' => $lots->awarded,
                        'euKnown' => $lots->euKnown,
                        'euFunded' => $lots->euFunded,
                    ],
                    'competition' => [
                        'lots' => $competition->lots,
                        'averageBids' => $competition->averageBids,
                        'medianBids' => $competition->medianBids,
                        'singleBidLots' => $competition->singleBidLots,
                    ],
                ];
            },
            true,
        );

        return new NoticeKpiData(
            notices: new NoticeKpiNoticeStatsData(
                total: (int) $payload['notices']['total'],
                last30: (int) $payload['notices']['last30'],
                previous30: (int) $payload['notices']['previous30'],
            ),
            lots: new NoticeKpiLotStatsData(
                lots: (int) $payload['lots']['lots'],
                totalValue: (float) $payload['lots']['totalValue'],
                withOutcome: (int) $payload['lots']['withOutcome'],
                awarded: (int) $payload['lots']['awarded'],
                euKnown: (int) $payload['lots']['euKnown'],
                euFunded: (int) $payload['lots']['euFunded'],
            ),
            competition: new NoticeKpiCompetitionData(
                lots: (int) $payload['competition']['lots'],
                averageBids: (float) $payload['competition']['averageBids'],
                medianBids: (float) $payload['competition']['medianBids'],
                singleBidLots: (int) $payload['competition']['singleBidLots'],
            ),
        );
    }

    /** @return array<int|string, mixed> */
    private function detailRelations(): array
    {
        return [
            'procedure.buyer.nutCode',
            'procedure.buyer.companySize',
            'procedure.cpvCode',
            'procedure.nutCode',
            'procedure.procedureType',
            'procedure.contractNature',
            'procedure.noticeLots' => fn($q) => $q->orderBy('lot_reference'),
            'procedure.notices' => fn($q) => $q->current()
                ->select(['id', 'notice_id', 'notice_version', 'notice_type', 'published_at', 'is_latest', 'procedure_id'])
                ->orderByDesc('published_at'),
            'procedure.notices.noticeType',
            'formType',
            'noticeType',
            'legalBasis',
            'versions' => fn($q) => $q
                ->select(['id', 'notice_id', 'notice_version', 'published_at', 'is_latest'])
                ->orderByDesc('notice_version'),
            'lotResults.lot',
            'lotResults.awardOutcome',
            'lotResults.nonAwardReason',
            'lotResults.submissionStats',
            'lotTenders' => fn($q) => $q->withIsWinner()->orderBy('rank'),
            'lotTenders.notice',
            'lotTenders.lot',
            'lotTenders.organizations',
            'lotTenders.subcontractingApplicability',
            'lotTenders.settledContracts',
            'settledContracts.notice',
            'lotSuppliers.organization',
            'settledContracts.tenders.organizations',
        ];
    }

    /** @param Builder<Notice> $query */
    private function applyAdvancedFilters(Builder $query, NoticeFilters $f): void
    {
        $procedure = fn(Closure $c) => $query->whereHas('procedure', $c);

        if ($f->cpv !== null) {
            $procedure(fn(Builder $q) => $q->where('main_cpv', 'like', $f->cpv . '%'));
        }

        if ($f->nuts !== null) {
            $procedure(fn(Builder $q) => $q->where('nuts_code', 'like', $f->nuts . '%'));
        }

        if ($f->contractTypes) {
            $procedure(fn(Builder $q) => $q->whereIn('contract_type', $f->contractTypes));
        }

        if ($f->procedureTypes) {
            $procedure(fn(Builder $q) => $q->whereIn('procedure_type', $f->procedureTypes));
        }

        if ($f->valueFrom !== null || $f->valueTo !== null) {
            $procedure(fn(Builder $q) => $q
                ->where('currency', 'EUR')
                ->when($f->valueFrom !== null, fn(Builder $q) => $q->where('estimated_value', '>=', $f->valueFrom))
                ->when($f->valueTo !== null, fn(Builder $q) => $q->where('estimated_value', '<=', $f->valueTo)));
        }

        if ($f->buyerId !== null) {
            $procedure(fn(Builder $q) => $q->where('buyer_id', $f->buyerId));
        }

        if ($f->supplierId !== null) {
            $query->whereHas('lotSuppliers', fn(Builder $q) => $q->where('organization_id', $f->supplierId));
        }

        if ($f->euFunded !== null) {
            $query->whereHas('procedure.noticeLots', fn(Builder $q) => $q->where('eu_funded', $f->euFunded));
        }

        if ($f->singleBid === true) {
            $query->whereHas('lotResults.totalTendersStat', fn(Builder $q) => $q->where('count', 1));
        }

        if ($f->hasContract !== null) {
            $f->hasContract ? $query->has('settledContracts') : $query->doesntHave('settledContracts');
        }
    }

    private function noticeStats(): NoticeKpiNoticeStatsData
    {
        $now = now();

        return new NoticeKpiNoticeStatsData(
            total: Notice::current()->count(),
            last30: Notice::current()->publishedBetween($now->copy()->subDays(30))->count(),
            previous30: Notice::current()->publishedBetween($now->copy()->subDays(60), $now->copy()->subDays(30))->count(),
        );
    }

    private function lotStats(): NoticeKpiLotStatsData
    {
        return new NoticeKpiLotStatsData(
            lots: LotResult::current()->count(),
            totalValue: (float) NoticeLot::current()->inEur()->sum('estimated_value'),
            withOutcome: LotResult::current()->withOutcome()->count(),
            awarded: LotResult::current()->awarded()->count(),
            euKnown: NoticeLot::current()->whereNotNull('eu_funded')->count(),
            euFunded: NoticeLot::current()->euFunded()->count(),
        );
    }

    private function competitionStats(): NoticeKpiCompetitionData
    {
        $statsQuery = LotResultSubmissionStat::query()
            ->where('category_code', LotResult::STAT_TOTAL_TENDERS)
            ->whereNotNull('count')
            ->whereHas('lotResult', fn(Builder $q) => $q->current());

        return new NoticeKpiCompetitionData(
            lots: (clone $statsQuery)->count(),
            averageBids: round((float) (clone $statsQuery)->avg('count'), 1),
            medianBids: round((float) (clone $statsQuery)
                ->selectRaw('PERCENTILE_CONT(0.5) WITHIN GROUP (ORDER BY count) AS median')
                ->value('median'), 1),
            singleBidLots: (clone $statsQuery)->where('count', 1)->count(),
        );
    }
}

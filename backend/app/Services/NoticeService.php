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

        $sort = $filters->sort;
        $direction = $filters->direction === 'asc' ? 'asc' : 'desc';

        $allowedSorts = ['created_at', 'published_at', 'notice_id', 'notice_type', 'form_type', 'procedure_id', 'is_latest'];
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
            'lotTenders.lot',
            'lotTenders.organizations',
            'lotTenders.subcontractingApplicability',
            'lotTenders.settledContracts',
            'lotSuppliers.organization',
            'settledContracts.tenders.organizations',
        ];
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

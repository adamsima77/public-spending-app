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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class NoticeService
{
    public function getNoticeDetail(Notice $notice): Notice
    {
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

        foreach ([
            'notice_type' => $filters->noticeTypes,
            'form_type' => $filters->formTypes,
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

        if ($filters->publishedFrom !== null) {
            $query->whereDate('published_at', '>=', $filters->publishedFrom);
        }

        if ($filters->publishedTo !== null) {
            $query->whereDate('published_at', '<=', $filters->publishedTo);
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

    public function getKpis(): NoticeKpiData
    {
        return new NoticeKpiData(
            notices: $this->noticeStats(),
            lots: $this->lotStats(),
            competition: $this->competitionStats(),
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

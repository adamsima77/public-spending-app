<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Notice;
use App\Services\Cache\RemembersByVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AnalyticService
{
    use RemembersByVersion;

    private const CACHE_TTL = 26 * 60 * 60;

    /**
     * @return list<array{year: int, count: int, value: float}>
     */
    public function yearlyAwards(): array
    {
        return $this->rememberVersioned(
            $this->versionedCacheKey('analytics:yearly-awards'),
            self::CACHE_TTL,
            fn(): array => $this->calculateYearlyAwards(),
            protectAgainstStampede: true,
        );
    }

    /**
     * @return list<array{year: int, count: int, value: float}>
     */
    private function calculateYearlyAwards(): array
    {
        $awarded = fn(Builder $query) => $query
            ->where('winning_currency', 'EUR')
            ->whereNotNull('winning_amount');

        $awardsByLotAndNotice = DB::table('lot_suppliers')
            ->select(['lot_id', 'notice_record_id'])
            ->selectRaw('MAX(winning_amount) as winning_amount')
            ->where('winning_currency', 'EUR')
            ->whereNotNull('winning_amount')
            ->groupBy('lot_id', 'notice_record_id');

        $awardedTotal = DB::query()
            ->fromSub($awardsByLotAndNotice, 'awards_by_lot_and_notice')
            ->selectRaw('SUM(awards_by_lot_and_notice.winning_amount)')
            ->whereColumn('awards_by_lot_and_notice.notice_record_id', 'notices.id');

        $notices = Notice::query()
            ->current()
            ->select(['id', 'published_at'])
            ->whereNotNull('published_at')
            ->whereHas('lotSuppliers', $awarded)
            ->selectSub($awardedTotal, 'awarded_total')
            ->lazyById(1000);

        $years = [];

        foreach ($notices as $notice) {
            $year = $notice->published_at->year;
            $years[$year] ??= ['year' => $year, 'count' => 0, 'value' => 0.0];
            $years[$year]['count']++;
            $years[$year]['value'] += (float) $notice->awarded_total;
        }

        ksort($years);

        return array_values($years);
    }
}

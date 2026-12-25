<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Notice;
use App\Models\NoticeLot;
use App\Services\Cache\RemembersByVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class RegionSpendingService
{
    use RemembersByVersion;

    private const CACHE_TTL = 26 * 60 * 60;

    public function byPlaceOfPerformance(int $level = 3): array
    {
        return $this->rememberVersioned(
            $this->versionedCacheKeyFor('region-spending:place-of-performance', ['level' => $level]),
            self::CACHE_TTL,
            fn(): array => $this->calculateByPlaceOfPerformance($level),
            protectAgainstStampede: true,
        );
    }

    private function calculateByPlaceOfPerformance(int $level): array
    {
        $awarded = fn(Builder $query) => $query
            ->current()
            ->where('winning_currency', 'EUR')
            ->whereNotNull('winning_amount');

        $awardsByLotAndNotice = DB::table('lot_suppliers')
            ->select(['lot_id', 'notice_record_id'])
            ->selectRaw('MAX(winning_amount) as winning_amount')
            ->where('winning_currency', 'EUR')
            ->whereNotNull('winning_amount')
            ->whereIn('notice_record_id', Notice::query()->current()->select('id'))
            ->groupBy('lot_id', 'notice_record_id');

        $awardedTotal = DB::query()
            ->fromSub($awardsByLotAndNotice, 'awards_by_lot_and_notice')
            ->selectRaw('SUM(awards_by_lot_and_notice.winning_amount)')
            ->whereColumn('awards_by_lot_and_notice.lot_id', 'notice_lots.id');

        $lots = NoticeLot::query()
            ->select(['id', 'procedure_id', 'nuts_code'])
            ->with('procedure:id,nuts_code')
            ->whereHas('lotSuppliers', $awarded)
            ->selectSub($awardedTotal, 'awarded_total')
            ->lazyById(1000);

        $totals = [];
        $unassigned = 0.0;

        foreach ($lots as $lot) {
            $amount = (float) $lot->awarded_total;
            $region = $this->regionCode($lot->nuts_code ?? $lot->procedure?->nuts_code, $level);

            if ($region === null) {
                $unassigned += $amount;

                continue;
            }

            $totals[$region] = ($totals[$region] ?? 0.0) + $amount;
        }

        return [
            'items' => collect($totals)
                ->map(fn(float $value, string $code) => ['code' => $code, 'value' => round($value, 2)])
                ->values()
                ->all(),
            'unassigned' => round($unassigned, 2),
        ];
    }

    private function regionCode(?string $code, int $level): ?string
    {
        $length = $level + 2;

        if ($code === null || strlen($code) < $length
            || ! str_starts_with($code, 'SK') || str_starts_with($code, 'SKZ')) {
            return null;
        }

        return substr($code, 0, $length);
    }
}

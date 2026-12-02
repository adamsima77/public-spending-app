<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read \App\DTOs\NoticeKpiNoticeStatsData $notices
 * @property-read \App\DTOs\NoticeKpiLotStatsData $lots
 * @property-read \App\DTOs\NoticeKpiCompetitionData $competition
 */
class NoticeKpiResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $notices = $this->notices;
        $lots = $this->lots;
        $competition = $this->competition;

        $noticesTotal = $notices->total;
        $noticesLast30 = $notices->last30;
        $noticesPrev30 = $notices->previous30;

        $lotsTotal = $lots->lots;
        $lotsTotalValue = $lots->totalValue;
        $lotsAwarded = $lots->awarded;
        $lotsWithOutcome = $lots->withOutcome;
        $lotsEuFunded = $lots->euFunded;
        $lotsEuKnown = $lots->euKnown;

        $competitionAvgBids = $competition->averageBids;
        $competitionSingleBid = $competition->singleBidLots;
        $competitionLots = $competition->lots;

        return [
            'notices' => [
                'total' => $noticesTotal,
                'last_30_days' => $noticesLast30,
                'change_percent' => $this->change($noticesLast30, $noticesPrev30),
            ],
            'lots' => [
                'total' => $lotsTotal,
                'total_estimated_value' => round($lotsTotalValue, 2),
                'currency' => 'EUR',
            ],
            'award_rate' => [
                'awarded' => $lotsAwarded,
                'of' => $lotsWithOutcome,
                'percent' => $this->percent($lotsAwarded, $lotsWithOutcome),
            ],
            'competition' => [
                'avg_bids_per_lot' => round($competitionAvgBids, 1),
                'single_bid_lots' => $competitionSingleBid,
                'single_bid_percent' => $this->percent($competitionSingleBid, $competitionLots),
            ],
            'eu_funding' => [
                'eu_funded_lots' => $lotsEuFunded,
                'percent' => $this->percent($lotsEuFunded, $lotsEuKnown),
            ],
        ];
    }

    private function percent(int $part, int $total): ?float
    {
        return $total > 0 ? round($part / $total * 100, 1) : null;
    }

    private function change(int $current, int $previous): ?float
    {
        return $previous > 0 ? round(($current - $previous) / $previous * 100, 1) : null;
    }
}

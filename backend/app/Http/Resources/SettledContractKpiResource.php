<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read \App\DTOs\SettledContractContractStatsData $contracts
 * @property-read \App\DTOs\SettledContractCoverageData $coverage
 * @property-read \App\DTOs\SettledContractReachData $reach
 * @property-read list<\App\DTOs\SettledContractMonthlyData> $monthly
 */
class SettledContractKpiResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'contracts' => [
                'total' => $this->contracts->total,
                'last_30' => $this->contracts->last30,
                'prev_30' => $this->contracts->previous30,
                'change_pct' => $this->contracts->changePct,
                'latest_conclusion' => $this->contracts->latestConclusion,
            ],
            'coverage' => [
                'with_url' => $this->coverage->withUrl,
                'with_url_pct' => $this->coverage->withUrlPct,
                'with_tenders' => $this->coverage->withTenders,
                'with_tenders_pct' => $this->coverage->withTendersPct,
                'with_tender_refs' => $this->coverage->withTenderRefs,
            ],
            'reach' => [
                'notices' => $this->reach->notices,
                'buyers' => $this->reach->buyers,
            ],
            'monthly' => collect($this->monthly)
                ->map(fn($month): array => [
                    'month' => $month->month,
                    'total' => $month->total,
                ])
                ->all(),
        ];
    }
}

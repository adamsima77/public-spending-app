<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class NoticeKpiData
{
    public function __construct(
        public NoticeKpiNoticeStatsData $notices,
        public NoticeKpiLotStatsData $lots,
        public NoticeKpiCompetitionData $competition,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Models\LotTender;

final readonly class TenderDetailData
{
    public function __construct(
        public LotTender $tender,
    ) {}
}

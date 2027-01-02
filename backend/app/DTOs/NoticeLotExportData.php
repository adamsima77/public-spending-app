<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Models\LotResult;
use App\Models\LotSupplier;
use App\Models\LotTender;
use App\Models\NoticeLot;
use Illuminate\Support\Collection;

final readonly class NoticeLotExportData
{
    /**
     * @param Collection<int, LotTender> $tenders
     * @param Collection<int, LotSupplier> $suppliers
     */
    public function __construct(
        public NoticeLot $lot,
        public ?LotResult $result,
        public Collection $tenders,
        public Collection $suppliers,
    ) {}
}

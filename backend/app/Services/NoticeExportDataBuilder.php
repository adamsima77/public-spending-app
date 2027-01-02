<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\NoticeExportData;
use App\DTOs\NoticeLotExportData;
use App\Models\Notice;

class NoticeExportDataBuilder
{
    public function build(Notice $notice): NoticeExportData
    {
        $notice->load([
            'noticeType',
            'formType',
            'legalBasis',
            'procedure.buyer',
            'procedure.procedureType',
            'procedure.contractNature',
            'procedure.cpvCode',
            'procedure.noticeLots',
            'lotResults.awardOutcome',
            'lotSuppliers.organization',
            'settledContracts',
        ]);

        $tenders = $notice->lotTenders()->withIsWinner()->with('organizations')->orderBy('rank')->get()->groupBy('lot_id');
        $results = $notice->lotResults->keyBy('lot_id');
        $suppliers = $notice->lotSuppliers->groupBy('lot_id');

        $lots = $notice->procedure?->noticeLots ?? collect();

        $referenced = $results->keys()->merge($tenders->keys())->merge($suppliers->keys())->filter()->unique();

        if ($referenced->isNotEmpty()) {
            $lots = $lots->whereIn('id', $referenced->all());
        }

        return new NoticeExportData(
            $notice,
            $lots->sortBy('lot_reference', SORT_NATURAL)->values()->map(fn($lot) => new NoticeLotExportData(
                $lot,
                $results->get($lot->id),
                $tenders->get($lot->id, collect()),
                $suppliers->get($lot->id, collect()),
            )),
        );
    }
}

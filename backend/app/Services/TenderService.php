<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\TenderDetailData;
use App\Models\LotTender;
use Closure;

class TenderService
{
    public function getTenderDetail(LotTender $tender): TenderDetailData
    {
        // Detail graphs are cached at the HTTP/Resource layer, outside this service.
        $tender = LotTender::query()
            ->withIsWinner()
            ->whereKey($tender->getKey())
            ->firstOrFail();

        $tender->load($this->detailRelations());

        return new TenderDetailData($tender);
    }

    /** @return array<int|string, string|Closure> */
    private function detailRelations(): array
    {
        return [
            'lot.procedure.buyer.nutCode',
            'lot.procedure.buyer.companySize',
            'lot.procedure.cpvCode',
            'lot.procedure.nutCode',
            'lot.procedure.procedureType',
            'lot.procedure.contractNature',
            'lot.cpvCode',
            'lot.nutCode',
            'lot.durationUnit',
            'lot.awardCriterionType',
            'lot.reservedExecutionType',
            'lot.reservedParticipationType',
            'lot.einvoicingPermission',
            'lot.variantsApplicability',
            'lot.suppliers.nutCode',
            'lot.suppliers.companySize',
            'lot.lotResults.awardOutcome',
            'lot.lotResults.nonAwardReason',
            'lot.lotResults.submissionStats',
            'lot.lotResults.notice.procedure.buyer',
            'lot.lotResults.notice.procedure.cpvCode',
            'lot.lotResults.notice.procedure.nutCode',
            'lot.lotResults.notice.procedure.procedureType',
            'lot.lotResults.notice.procedure.contractNature',
            'lot.lotResults.notice.noticeType',
            'lot.lotResults.notice.formType',
            'lot.lotResults.notice.legalBasis',
            'lot.tenders' => fn($query) => $query->withIsWinner(),
            'lot.tenders.organizations.nutCode',
            'lot.tenders.organizations.companySize',
            'lot.tenders.subcontractingApplicability',
            'lot.tenders.settledContracts.notice.procedure.buyer',
            'lot.tenders.settledContracts.notice.procedure.cpvCode',
            'lot.tenders.settledContracts.notice.procedure.nutCode',
            'lot.tenders.settledContracts.notice.procedure.procedureType',
            'lot.tenders.settledContracts.notice.procedure.contractNature',
            'lot.tenders.settledContracts.notice.formType',
            'lot.tenders.settledContracts.notice.noticeType',
            'lot.tenders.settledContracts.notice.legalBasis',
            'lot.tenders.settledContracts.tenders.organizations',
            'lot.tenders.settledContracts.tenders.lot',
            'notice.procedure.buyer.nutCode',
            'notice.procedure.buyer.companySize',
            'notice.procedure.cpvCode',
            'notice.procedure.nutCode',
            'notice.procedure.procedureType',
            'notice.procedure.contractNature',
            'notice.formType',
            'notice.noticeType',
            'notice.legalBasis',
            'organizations.nutCode',
            'organizations.companySize',
            'subcontractingApplicability',
            'settledContracts.notice.procedure.buyer',
            'settledContracts.notice.procedure.cpvCode',
            'settledContracts.notice.procedure.nutCode',
            'settledContracts.notice.procedure.procedureType',
            'settledContracts.notice.procedure.contractNature',
            'settledContracts.notice.formType',
            'settledContracts.notice.noticeType',
            'settledContracts.notice.legalBasis',
            'settledContracts.tenders.organizations',
            'settledContracts.tenders.lot',
        ];
    }
}

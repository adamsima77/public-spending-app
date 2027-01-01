<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\TenderDetailData;
use App\Models\LotTender;
use Closure;
use Illuminate\Database\Eloquent\Builder;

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

    public function resolveRouteIdentifier(string $identifier): LotTender
    {
        if (ctype_digit($identifier)) {
            return LotTender::query()->findOrFail((int) $identifier);
        }

        if (str_contains($identifier, '~')) {
            [$noticeId, $versionOrTenderRef, $tenderRef] = array_pad(explode('~', $identifier, 3), 3, null);

            if ($noticeId === '' || $versionOrTenderRef === null) {
                abort(404);
            }

            return $this->findTenderByExternalIdentifierParts($noticeId, $versionOrTenderRef, $tenderRef);
        }

        $parts = explode('-', $identifier);

        if (count($parts) < 2) {
            abort(404);
        }

        for ($noticeEnd = count($parts) - 2; $noticeEnd > 0; $noticeEnd--) {
            $noticeId = implode('-', array_slice($parts, 0, $noticeEnd));
            $version = $parts[$noticeEnd];

            if (! ctype_digit($version)) {
                continue;
            }

            $tender = $this->findTenderByExternalIdentifierParts(
                $noticeId,
                $version,
                implode('-', array_slice($parts, $noticeEnd + 1)),
                false,
            );

            if ($tender !== null) {
                return $tender;
            }
        }

        for ($noticeEnd = count($parts) - 1; $noticeEnd > 0; $noticeEnd--) {
            $tender = $this->findTenderByExternalIdentifierParts(
                implode('-', array_slice($parts, 0, $noticeEnd)),
                implode('-', array_slice($parts, $noticeEnd)),
                null,
                false,
            );

            if ($tender !== null) {
                return $tender;
            }
        }

        abort(404);
    }

    private function findTenderByExternalIdentifierParts(
        string $noticeId,
        string $versionOrTenderRef,
        ?string $tenderRef,
        bool $failOnMissing = true,
    ): ?LotTender {
        $query = LotTender::query()
            ->where('notice_id', $noticeId)
            ->whereHas('notice', function (Builder $query) use ($noticeId, $versionOrTenderRef, $tenderRef): void {
                $query->where('notice_id', $noticeId);

                if ($tenderRef === null) {
                    $query->current();
                } else {
                    if (! ctype_digit($versionOrTenderRef)) {
                        abort(404);
                    }

                    $query->where('notice_version', (int) $versionOrTenderRef);
                }
            })
            ->where('tender_ref', $tenderRef ?? $versionOrTenderRef);

        return $failOnMissing ? $query->firstOrFail() : $query->first();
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

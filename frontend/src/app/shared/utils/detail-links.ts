import {
  NoticeResource,
  NoticeLotResource,
  LotTenderResource,
  ProcedureResource,
  SettledContractResource,
  OrganizationResource,
} from '@generated';

export type DetailLink = (string | number)[];
type LotLinkInput = Pick<NoticeLotResource, 'id' | 'lot_reference'> & {
  procedure?: Pick<ProcedureResource, 'procedure_identifier'> | null;
};
type OrganizationLinkInput = Pick<OrganizationResource, 'id' | 'country' | 'cin' | 'tin'>;
type TenderLinkInput = Pick<LotTenderResource, 'notice_id' | 'tender_ref'> & {
  notice?: Pick<NoticeResource, 'notice_version'> | null;
};
type ContractLinkInput = Pick<SettledContractResource, 'notice_id' | 'contract_ref'> & {
  notice?: Pick<NoticeResource, 'notice_version'> | null;
};

export function noticeDetailLink(
  notice: Pick<NoticeResource, 'notice_id' | 'notice_version'>,
): DetailLink {
  return ['/oznamenia', `${notice.notice_id}-${String(notice.notice_version)}`];
}

export function lotDetailLink(
  lot: LotLinkInput,
  procedureIdentifier = lot.procedure?.procedure_identifier,
): DetailLink {
  const identifier = procedureIdentifier;

  return identifier
    ? ['/casti-zakazky', `${identifier}-${lot.lot_reference}`]
    : ['/casti-zakazky', String(lot.id)];
}

export function tenderDetailLink(tender: TenderLinkInput): DetailLink {
  const version = tender.notice?.notice_version;
  const identifier =
    version === undefined
      ? `${tender.notice_id}-${tender.tender_ref}`
      : `${tender.notice_id}-${String(version)}-${tender.tender_ref}`;

  return ['/ponuky', identifier];
}

export function contractDetailLink(contract: ContractLinkInput): DetailLink {
  const version = contract.notice?.notice_version;
  const identifier =
    version === undefined
      ? `${contract.notice_id}-${contract.contract_ref}`
      : `${contract.notice_id}-${String(version)}-${contract.contract_ref}`;

  return ['/zmluvy', identifier];
}

export function organizationDetailLink(organization: OrganizationLinkInput): DetailLink {
  return ['/organizacie', organizationRouteIdentifier(organization)];
}

export function organizationRouteIdentifier(organization: OrganizationLinkInput): string {
  const country =
    organization.country === null || organization.country === '' ? '_' : organization.country;

  if (organization.cin) {
    return `cin-${country}-${organization.cin}`;
  }

  if (organization.tin) {
    return `tin-${country}-${organization.tin}`;
  }

  return `id-${String(organization.id)}`;
}

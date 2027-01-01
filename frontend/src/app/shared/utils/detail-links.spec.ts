import {
  contractDetailLink,
  lotDetailLink,
  noticeDetailLink,
  organizationDetailLink,
  tenderDetailLink,
} from './detail-links';

describe('detail links', () => {
  it('uses the notice identifier and version instead of the row ID', () => {
    expect(noticeDetailLink({ notice_id: 'N-123', notice_version: 2 })).toEqual([
      '/oznamenia',
      'N-123-2',
    ]);
  });

  it('uses the procedure identifier to disambiguate lot references', () => {
    expect(
      lotDetailLink({
        id: 45,
        lot_reference: 'LOT-1',
        procedure: { procedure_identifier: 'PROC-9' },
      }),
    ).toEqual(['/casti-zakazky', 'PROC-9-LOT-1']);
  });

  it('uses notice-scoped tender and contract references', () => {
    expect(
      tenderDetailLink({
        notice_id: 'N-123',
        tender_ref: 'TEN-2',
        notice: { notice_version: 3 },
      }),
    ).toEqual(['/ponuky', 'N-123-3-TEN-2']);
    expect(
      contractDetailLink({
        notice_id: 'N-123',
        contract_ref: 'CON-3',
        notice: { notice_version: 4 },
      }),
    ).toEqual(['/zmluvy', 'N-123-4-CON-3']);
  });

  it('uses business identifiers for organizations and falls back only when absent', () => {
    expect(organizationDetailLink({ id: 7, country: 'SK', cin: '12345678', tin: null })).toEqual([
      '/organizacie',
      'cin-SK-12345678',
    ]);
    expect(organizationDetailLink({ id: 8, country: null, cin: null, tin: 'TIN-1' })).toEqual([
      '/organizacie',
      'tin-_-TIN-1',
    ]);
    expect(organizationDetailLink({ id: 9, country: null, cin: null, tin: null })).toEqual([
      '/organizacie',
      'id-9',
    ]);
  });
});

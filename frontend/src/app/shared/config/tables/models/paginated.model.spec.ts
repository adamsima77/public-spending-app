import { toPageSize } from './paginated.model';

describe('toPageSize', () => {
  it('converts supported URL values to API page sizes', () => {
    expect(toPageSize('50')).toBe(50);
  });

  it('uses the supplied fallback for unsupported values', () => {
    expect(toPageSize('20', 10)).toBe(10);
  });
});

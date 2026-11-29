import { TestBed } from '@angular/core/testing';
import { OrganizationTendersFacade } from './organization-tenders-facade';

describe('OrganizationTendersFacade', () => {
  let service: OrganizationTendersFacade;

  beforeEach(() => {
    TestBed.configureTestingModule({});
    service = TestBed.inject(OrganizationTendersFacade);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});

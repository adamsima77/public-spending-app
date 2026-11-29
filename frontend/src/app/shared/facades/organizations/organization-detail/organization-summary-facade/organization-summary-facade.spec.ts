import { TestBed } from '@angular/core/testing';
import { OrganizationSummaryFacade } from './organization-summary-facade';

describe('OrganizationSummaryFacade', () => {
  let service: OrganizationSummaryFacade;

  beforeEach(() => {
    TestBed.configureTestingModule({});
    service = TestBed.inject(OrganizationSummaryFacade);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});

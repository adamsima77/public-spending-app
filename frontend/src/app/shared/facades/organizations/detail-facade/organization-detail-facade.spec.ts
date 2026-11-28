import { TestBed } from '@angular/core/testing';
import { OrganizationDetailFacade } from './organization-detail-facade';

describe('OrganizationDetailFacade', () => {
  let service: OrganizationDetailFacade;

  beforeEach(() => {
    TestBed.configureTestingModule({});
    service = TestBed.inject(OrganizationDetailFacade);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});

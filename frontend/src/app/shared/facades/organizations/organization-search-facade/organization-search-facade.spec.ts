import { TestBed } from '@angular/core/testing';
import { OrganizationSearchFacade } from './organization-search-facade';

describe('OrganizationSearchFacade', () => {
  let service: OrganizationSearchFacade;

  beforeEach(() => {
    TestBed.configureTestingModule({});
    service = TestBed.inject(OrganizationSearchFacade);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});

import { TestBed } from '@angular/core/testing';
import { OrganizationWonLotsFacade } from './organization-won-lots-facade';

describe('OrganizationWonLotsFacade', () => {
  let service: OrganizationWonLotsFacade;

  beforeEach(() => {
    TestBed.configureTestingModule({});
    service = TestBed.inject(OrganizationWonLotsFacade);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});

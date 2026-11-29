import { TestBed } from '@angular/core/testing';
import { OrganizationContractsFacade } from './organization-contracts-facade';

describe('OrganizationContractsFacade', () => {
  let service: OrganizationContractsFacade;

  beforeEach(() => {
    TestBed.configureTestingModule({});
    service = TestBed.inject(OrganizationContractsFacade);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});

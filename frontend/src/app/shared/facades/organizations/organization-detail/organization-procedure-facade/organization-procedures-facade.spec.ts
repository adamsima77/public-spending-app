import { TestBed } from '@angular/core/testing';
import { OrganizationProceduresFacade } from './organization-procedures-facade';

describe('OrganizationProcedureFacade', () => {
  let service: OrganizationProceduresFacade;

  beforeEach(() => {
    TestBed.configureTestingModule({});
    service = TestBed.inject(OrganizationProceduresFacade);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});

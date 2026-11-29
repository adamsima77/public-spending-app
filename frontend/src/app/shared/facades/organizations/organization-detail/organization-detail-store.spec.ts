import { TestBed } from '@angular/core/testing';
import { OrganizationDetailStore } from './organization-detail-store';

describe('OrganizationDetailStore', () => {
  let service: OrganizationDetailStore;

  beforeEach(() => {
    TestBed.configureTestingModule({});
    service = TestBed.inject(OrganizationDetailStore);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});

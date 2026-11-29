import { TestBed } from '@angular/core/testing';
import { OrganizationTimelineFacade } from './organization-timeline-facade';

describe('OrganizationTimelineFacade', () => {
  let service: OrganizationTimelineFacade;

  beforeEach(() => {
    TestBed.configureTestingModule({});
    service = TestBed.inject(OrganizationTimelineFacade);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});

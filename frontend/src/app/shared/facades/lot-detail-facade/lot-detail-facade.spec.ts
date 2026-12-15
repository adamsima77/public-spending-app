import { TestBed } from '@angular/core/testing';
import { LotDetailFacade } from './lot-detail-facade';

describe('LotDetailFacade', () => {
  let service: LotDetailFacade;

  beforeEach(() => {
    TestBed.configureTestingModule({});
    service = TestBed.inject(LotDetailFacade);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});

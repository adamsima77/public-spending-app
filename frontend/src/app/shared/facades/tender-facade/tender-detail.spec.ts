import { TestBed } from '@angular/core/testing';
import { TenderDetailFacade } from './tender-detail';

describe('TenderDetailFacade', () => {
  let service: TenderDetailFacade;

  beforeEach(() => {
    TestBed.configureTestingModule({});
    service = TestBed.inject(TenderDetailFacade);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});

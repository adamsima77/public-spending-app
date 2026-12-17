import { TestBed } from '@angular/core/testing';
import { NoticeDetailFacade } from './notice-detail';

describe('NoticeDetailFacade', () => {
  let service: NoticeDetailFacade;

  beforeEach(() => {
    TestBed.configureTestingModule({});
    service = TestBed.inject(NoticeDetailFacade);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});

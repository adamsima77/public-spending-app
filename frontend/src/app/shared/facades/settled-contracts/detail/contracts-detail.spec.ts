import { TestBed } from '@angular/core/testing';
import { ContractsDetail } from './contracts-detail';

describe('ContractsDetail', () => {
  let service: ContractsDetail;

  beforeEach(() => {
    TestBed.configureTestingModule({});
    service = TestBed.inject(ContractsDetail);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});

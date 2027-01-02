import { TestBed } from '@angular/core/testing';
import { ExportPolling } from './export-polling';

describe('ExportPolling', () => {
  let service: ExportPolling;

  beforeEach(() => {
    TestBed.configureTestingModule({});
    service = TestBed.inject(ExportPolling);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});

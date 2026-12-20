import { ComponentFixture, TestBed } from '@angular/core/testing';
import { LatestContracts } from './latest-contracts';

describe('LatestContracts', () => {
  let component: LatestContracts;
  let fixture: ComponentFixture<LatestContracts>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [LatestContracts],
    }).compileComponents();

    fixture = TestBed.createComponent(LatestContracts);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

import { ComponentFixture, TestBed } from '@angular/core/testing';
import { RegionEchart } from './region-echart';

describe('RegionEchart', () => {
  let component: RegionEchart;
  let fixture: ComponentFixture<RegionEchart>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [RegionEchart],
    }).compileComponents();

    fixture = TestBed.createComponent(RegionEchart);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

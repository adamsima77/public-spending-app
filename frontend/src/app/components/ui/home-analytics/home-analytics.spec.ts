import { ComponentFixture, TestBed } from '@angular/core/testing';
import { HomeAnalytics } from './home-analytics';

describe('HomeAnalytics', () => {
  let component: HomeAnalytics;
  let fixture: ComponentFixture<HomeAnalytics>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [HomeAnalytics],
    }).compileComponents();

    fixture = TestBed.createComponent(HomeAnalytics);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

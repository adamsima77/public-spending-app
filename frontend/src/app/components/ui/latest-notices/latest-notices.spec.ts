import { ComponentFixture, TestBed } from '@angular/core/testing';
import { LatestNotices } from './latest-notices';

describe('LatestNotices', () => {
  let component: LatestNotices;
  let fixture: ComponentFixture<LatestNotices>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [LatestNotices],
    }).compileComponents();

    fixture = TestBed.createComponent(LatestNotices);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

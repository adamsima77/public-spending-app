import { ComponentFixture, TestBed } from '@angular/core/testing';
import { HomeMethodology } from './home-methodology';

describe('HomeMethodology', () => {
  let component: HomeMethodology;
  let fixture: ComponentFixture<HomeMethodology>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [HomeMethodology],
    }).compileComponents();

    fixture = TestBed.createComponent(HomeMethodology);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

import { ComponentFixture, TestBed } from '@angular/core/testing';
import { OrganizationWonLots } from './organization-won-lots';

describe('OrganizationWonLots', () => {
  let component: OrganizationWonLots;
  let fixture: ComponentFixture<OrganizationWonLots>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [OrganizationWonLots],
    }).compileComponents();

    fixture = TestBed.createComponent(OrganizationWonLots);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

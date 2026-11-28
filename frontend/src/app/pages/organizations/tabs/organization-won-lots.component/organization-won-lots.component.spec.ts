import { ComponentFixture, TestBed } from '@angular/core/testing';
import { OrganizationWonLotsComponent } from './organization-won-lots.component';

describe('OrganizationWonLotsComponent', () => {
  let component: OrganizationWonLotsComponent;
  let fixture: ComponentFixture<OrganizationWonLotsComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [OrganizationWonLotsComponent],
    }).compileComponents();

    fixture = TestBed.createComponent(OrganizationWonLotsComponent);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

import { ComponentFixture, TestBed } from '@angular/core/testing';
import { OrganizationSummaryComponent } from './organization-summary.component';

describe('OrganizationSummaryComponent', () => {
  let component: OrganizationSummaryComponent;
  let fixture: ComponentFixture<OrganizationSummaryComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [OrganizationSummaryComponent],
    }).compileComponents();

    fixture = TestBed.createComponent(OrganizationSummaryComponent);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

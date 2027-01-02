import { ComponentFixture, TestBed } from '@angular/core/testing';
import { OrganizationAdvancedFilters } from './organization-advanced-filters';

describe('OrganizationAdvancedFilters', () => {
  let component: OrganizationAdvancedFilters;
  let fixture: ComponentFixture<OrganizationAdvancedFilters>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [OrganizationAdvancedFilters],
    }).compileComponents();

    fixture = TestBed.createComponent(OrganizationAdvancedFilters);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

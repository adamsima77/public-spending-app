import { ComponentFixture, TestBed } from '@angular/core/testing';
import { OrganizationTenders } from './organization-tenders';

describe('OrganizationTenders', () => {
  let component: OrganizationTenders;
  let fixture: ComponentFixture<OrganizationTenders>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [OrganizationTenders],
    }).compileComponents();

    fixture = TestBed.createComponent(OrganizationTenders);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

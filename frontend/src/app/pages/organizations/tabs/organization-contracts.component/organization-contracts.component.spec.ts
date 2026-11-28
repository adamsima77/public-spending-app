import { ComponentFixture, TestBed } from '@angular/core/testing';
import { OrganizationContractsComponent } from './organization-contracts.component';

describe('OrganizationContractsComponent', () => {
  let component: OrganizationContractsComponent;
  let fixture: ComponentFixture<OrganizationContractsComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [OrganizationContractsComponent],
    }).compileComponents();

    fixture = TestBed.createComponent(OrganizationContractsComponent);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

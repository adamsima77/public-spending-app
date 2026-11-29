import { ComponentFixture, TestBed } from '@angular/core/testing';
import { OrganizationContracts } from './organization-contracts';

describe('OrganizationContracts', () => {
  let component: OrganizationContracts;
  let fixture: ComponentFixture<OrganizationContracts>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [OrganizationContracts],
    }).compileComponents();

    fixture = TestBed.createComponent(OrganizationContracts);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

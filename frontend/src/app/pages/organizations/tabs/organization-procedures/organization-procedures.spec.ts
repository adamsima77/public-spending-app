import { ComponentFixture, TestBed } from '@angular/core/testing';
import { OrganizationProcedures } from './organization-procedures';

describe('OrganizationProcedures', () => {
  let component: OrganizationProcedures;
  let fixture: ComponentFixture<OrganizationProcedures>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [OrganizationProcedures],
    }).compileComponents();

    fixture = TestBed.createComponent(OrganizationProcedures);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

import { ComponentFixture, TestBed } from '@angular/core/testing';
import { OrganizationProceduresComponent } from './organization-procedures.component';

describe('OrganizationProceduresComponent', () => {
  let component: OrganizationProceduresComponent;
  let fixture: ComponentFixture<OrganizationProceduresComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [OrganizationProceduresComponent],
    }).compileComponents();

    fixture = TestBed.createComponent(OrganizationProceduresComponent);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

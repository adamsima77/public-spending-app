import { ComponentFixture, TestBed } from '@angular/core/testing';
import { OrganizationTendersComponent } from './organization-tenders.component';

describe('OrganizationTendersComponent', () => {
  let component: OrganizationTendersComponent;
  let fixture: ComponentFixture<OrganizationTendersComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [OrganizationTendersComponent],
    }).compileComponents();

    fixture = TestBed.createComponent(OrganizationTendersComponent);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

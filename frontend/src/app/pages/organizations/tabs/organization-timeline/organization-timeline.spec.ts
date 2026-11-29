import { ComponentFixture, TestBed } from '@angular/core/testing';
import { OrganizationTimeline } from './organization-timeline';

describe('OrganizationTimeline', () => {
  let component: OrganizationTimeline;
  let fixture: ComponentFixture<OrganizationTimeline>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [OrganizationTimeline],
    }).compileComponents();

    fixture = TestBed.createComponent(OrganizationTimeline);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

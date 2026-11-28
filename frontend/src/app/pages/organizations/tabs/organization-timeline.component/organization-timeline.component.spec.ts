import { ComponentFixture, TestBed } from '@angular/core/testing';
import { OrganizationTimelineComponent } from './organization-timeline.component';

describe('OrganizationTimelineComponent', () => {
  let component: OrganizationTimelineComponent;
  let fixture: ComponentFixture<OrganizationTimelineComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [OrganizationTimelineComponent],
    }).compileComponents();

    fixture = TestBed.createComponent(OrganizationTimelineComponent);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

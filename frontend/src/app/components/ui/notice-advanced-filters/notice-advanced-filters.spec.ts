import { ComponentFixture, TestBed } from '@angular/core/testing';
import { NoticeAdvancedFilters } from './notice-advanced-filters';

describe('NoticeAdvancedFilters', () => {
  let component: NoticeAdvancedFilters;
  let fixture: ComponentFixture<NoticeAdvancedFilters>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [NoticeAdvancedFilters],
    }).compileComponents();

    fixture = TestBed.createComponent(NoticeAdvancedFilters);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

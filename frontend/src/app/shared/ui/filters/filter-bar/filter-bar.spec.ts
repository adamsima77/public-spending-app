import { ComponentFixture, TestBed } from '@angular/core/testing';
import { FilterBar } from './filter-bar';

describe('FilterBar', () => {
  let component: FilterBar;
  let fixture: ComponentFixture<FilterBar>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [FilterBar],
    }).compileComponents();

    fixture = TestBed.createComponent(FilterBar);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('stacks secondary filters when requested', () => {
    fixture.componentRef.setInput('stackSecondary', true);
    fixture.detectChanges();
    const secondaryRow = (fixture.nativeElement as HTMLElement).querySelector(
      '.filters-row--secondary',
    );

    expect(secondaryRow?.classList.contains('filters-row--secondary-stacked')).toBe(true);
  });
});

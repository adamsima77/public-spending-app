import { ComponentFixture, TestBed } from '@angular/core/testing';
import { FormControl } from '@angular/forms';
import { FilterBoolean } from './filter-boolean';

describe('FilterBoolean', () => {
  let component: FilterBoolean;
  let fixture: ComponentFixture<FilterBoolean>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [FilterBoolean],
    }).compileComponents();

    fixture = TestBed.createComponent(FilterBoolean);
    fixture.componentRef.setInput('label', 'Boolean filter');
    fixture.componentRef.setInput('control', new FormControl<boolean | null>(null));
    component = fixture.componentInstance;
    fixture.detectChanges();
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('uses outlined appearance like other filter fields', () => {
    const formField = (fixture.nativeElement as HTMLElement).querySelector('mat-form-field');

    expect(formField?.classList.contains('mat-form-field-appearance-outline')).toBe(true);
  });
});

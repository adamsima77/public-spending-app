import { FormControl } from '@angular/forms';
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { FilterSelect } from './filter-select';

describe('FilterSelect', () => {
  let component: FilterSelect;
  let fixture: ComponentFixture<FilterSelect>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [FilterSelect],
    }).compileComponents();

    fixture = TestBed.createComponent(FilterSelect<string>);
    fixture.componentRef.setInput('label', 'Filter');
    fixture.componentRef.setInput('options', []);
    fixture.componentRef.setInput('control', new FormControl<string[]>([], { nonNullable: true }));
    component = fixture.componentInstance;
    fixture.detectChanges();
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

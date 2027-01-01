import { ComponentFixture, TestBed } from '@angular/core/testing';
import { FormControl, FormGroup } from '@angular/forms';
import { NoticeFilterForm } from '@shared/models/notices.model';
import { FilterLookup } from '@shared/ui/filters/models/filter-lookup.model';
import { FilterOption } from '@shared/ui/filters/models/filter-option.model';
import { signal } from '@angular/core';
import { NoticeAdvancedFilters } from './notice-advanced-filters';

describe('NoticeAdvancedFilters', () => {
  let component: NoticeAdvancedFilters;
  let fixture: ComponentFixture<NoticeAdvancedFilters>;

  const emptyLookup = (): FilterLookup => ({
    options: signal<FilterOption[]>([]),
    selected: signal<FilterOption | null>(null),
    onQuery: vi.fn(),
  });

  const form = (): NoticeFilterForm =>
    new FormGroup({
      search: new FormControl('', { nonNullable: true }),
      notice_type: new FormControl<string[]>([], { nonNullable: true }),
      form_type: new FormControl<string[]>([], { nonNullable: true }),
      procedure_id: new FormControl<number | null>(null),
      is_latest: new FormControl<boolean | null>(null),
      published_from: new FormControl<string | Date | null>(null),
      published_to: new FormControl<string | Date | null>(null),
      cpv: new FormControl('', { nonNullable: true }),
      nuts: new FormControl('', { nonNullable: true }),
      contract_type: new FormControl<string[]>([], { nonNullable: true }),
      procedure_type: new FormControl<string[]>([], { nonNullable: true }),
      value_from: new FormControl<number | null>(null),
      value_to: new FormControl<number | null>(null),
      buyer_id: new FormControl('', { nonNullable: true }),
      supplier_id: new FormControl('', { nonNullable: true }),
      eu_funded: new FormControl<boolean | null>(null),
      single_bid: new FormControl<boolean | null>(null),
      has_contract: new FormControl<boolean | null>(null),
    });

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [NoticeAdvancedFilters],
    }).compileComponents();

    fixture = TestBed.createComponent(NoticeAdvancedFilters);
    fixture.componentRef.setInput('form', form());
    fixture.componentRef.setInput('buyers', emptyLookup());
    fixture.componentRef.setInput('suppliers', emptyLookup());
    fixture.componentRef.setInput('cpv', emptyLookup());
    fixture.componentRef.setInput('nuts', emptyLookup());
    fixture.componentRef.setInput('contractTypes', []);
    fixture.componentRef.setInput('procedureTypes', []);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

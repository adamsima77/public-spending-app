import { ComponentFixture, TestBed } from '@angular/core/testing';
import { signal } from '@angular/core';
import { FormControl, FormGroup } from '@angular/forms';
import { SettledContractFilterForm } from '@shared/models/settled-contracts.model';
import { FilterLookup } from '@shared/ui/filters/models/filter-lookup.model';
import { FilterOption } from '@shared/ui/filters/models/filter-option.model';
import { SettledContractAdvancedFilters } from './settled-contract-advanced-filters';

describe('SettledContractAdvancedFilters', () => {
  let component: SettledContractAdvancedFilters;
  let fixture: ComponentFixture<SettledContractAdvancedFilters>;

  const emptyLookup = (): FilterLookup => ({
    options: signal<FilterOption[]>([]),
    selected: signal<FilterOption | null>(null),
    onQuery: vi.fn(),
  });

  const form = (): SettledContractFilterForm =>
    new FormGroup({
      search: new FormControl('', { nonNullable: true }),
      buyer_id: new FormControl('', { nonNullable: true }),
      conclusion_from: new FormControl<string | Date | null>(null),
      conclusion_to: new FormControl<string | Date | null>(null),
      has_url: new FormControl<string[]>([], { nonNullable: true }),
      has_tenders: new FormControl<string[]>([], { nonNullable: true }),
      only_current: new FormControl<string[]>([], { nonNullable: true }),
      supplier_id: new FormControl('', { nonNullable: true }),
      contract_type: new FormControl<string[]>([], { nonNullable: true }),
      procedure_type: new FormControl<string[]>([], { nonNullable: true }),
      cpv: new FormControl('', { nonNullable: true }),
      nuts: new FormControl('', { nonNullable: true }),
      value_from: new FormControl<number | null>(null),
      value_to: new FormControl<number | null>(null),
      single_bid: new FormControl<boolean | null>(null),
    });

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [SettledContractAdvancedFilters],
    }).compileComponents();

    fixture = TestBed.createComponent(SettledContractAdvancedFilters);
    fixture.componentRef.setInput('form', form());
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

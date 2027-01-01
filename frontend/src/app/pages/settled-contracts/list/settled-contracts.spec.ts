import { ComponentFixture, TestBed } from '@angular/core/testing';
import { FormControl, FormGroup } from '@angular/forms';
import { signal } from '@angular/core';
import { of } from 'rxjs';
import { SettledContractFacade } from '@shared/facades/settled-contracts/list/settled-contract-facade';
import { SettledContractFilterForm } from '@shared/models/settled-contracts.model';
import { FilterLookup } from '@shared/ui/filters/models/filter-lookup.model';
import { FilterOption } from '@shared/ui/filters/models/filter-option.model';
import { SettledContracts } from './settled-contracts';

describe('SettledContracts', () => {
  let component: SettledContracts;
  let fixture: ComponentFixture<SettledContracts>;

  const emptyLookup = (): FilterLookup => ({
    options: signal<FilterOption[]>([]),
    selected: signal<FilterOption | null>(null),
    onQuery: vi.fn(),
  });

  const createFilterForm = (): SettledContractFilterForm =>
    new FormGroup({
      search: new FormControl('', { nonNullable: true }),
      buyer_id: new FormControl('', { nonNullable: true }),
      conclusion_from: new FormControl<string | Date | null>('', { nonNullable: true }),
      conclusion_to: new FormControl<string | Date | null>('', { nonNullable: true }),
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
    const facade = {
      getInitialFilterValues: createFilterForm,
      getContractTypes: () => of([]),
      getProcedureTypes: () => of([]),
      connectSettledContracts: () => ({
        settledContracts: signal(undefined),
        loading: signal(false),
        error: signal(false),
        reload: vi.fn(),
        hasActiveFilters: signal(false),
        buyers: emptyLookup(),
        suppliers: emptyLookup(),
        cpv: emptyLookup(),
        nuts: emptyLookup(),
      }),
      connectKpis: () => ({
        kpis: signal(undefined),
        loading: signal(false),
        error: signal(false),
        reload: vi.fn(),
      }),
      toKpiCards: () => [],
    };

    await TestBed.configureTestingModule({
      imports: [SettledContracts],
      providers: [{ provide: SettledContractFacade, useValue: facade }],
    }).compileComponents();

    fixture = TestBed.createComponent(SettledContracts);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});

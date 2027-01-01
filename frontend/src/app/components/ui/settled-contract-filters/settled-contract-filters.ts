import { ChangeDetectionStrategy, Component, computed, input, OnInit } from '@angular/core';
import { toObservable, toSignal } from '@angular/core/rxjs-interop';
import { startWith, switchMap } from 'rxjs';
import { FilterBar } from '@shared/ui/filters/filter-bar/filter-bar';
import { SearchField } from '@shared/ui/filters/search-field/search-field';
import { FilterChips } from '@shared/ui/filters/filter-chips/filter-chips';
import { FilterDateRange } from '@shared/ui/filters/filter-date-range/filter-date-range';
import { FilterAutocomplete } from '@shared/ui/filters/filter-autocomplete/filter-autocomplete';
import { FilterOption } from '@shared/ui/filters/models/filter-option.model';
import { FilterLookup } from '@shared/ui/filters/models/filter-lookup.model';
import { AccordionPanel } from '@shared/ui/accordion/accordion-panel/accordion-panel';
import { SettledContractAdvancedFilters } from '@components/ui/settled-contract-advanced-filters/settled-contract-advanced-filters';
import { BuyerFilter, SettledContractFilterForm } from '@shared/models/settled-contracts.model';

@Component({
  selector: 'app-settled-contract-filters',
  imports: [
    FilterBar,
    SearchField,
    FilterAutocomplete,
    FilterDateRange,
    FilterChips,
    AccordionPanel,
    SettledContractAdvancedFilters,
  ],
  styleUrl: './settled-contract-filters.scss',
  templateUrl: './settled-contract-filters.html',
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class SettledContractFilters implements OnInit {
  readonly form = input.required<SettledContractFilterForm>();
  readonly buyers = input.required<BuyerFilter>();
  readonly suppliers = input.required<FilterLookup>();
  readonly cpv = input.required<FilterLookup>();
  readonly nuts = input.required<FilterLookup>();
  readonly contractTypes = input.required<readonly FilterOption[]>();
  readonly procedureTypes = input.required<readonly FilterOption[]>();

  protected advancedOpen = false;

  protected readonly yesNo: FilterOption[] = [
    { value: '1', label: 'Áno' },
    { value: '0', label: 'Nie' },
  ];

  protected readonly currentOnly: FilterOption[] = [{ value: '1', label: 'Len aktuálne' }];

  private readonly value = toSignal(
    toObservable(this.form).pipe(switchMap((f) => f.valueChanges.pipe(startWith(f.value)))),
  );

  protected readonly hasActive = computed(() =>
    Object.values(this.value() ?? {}).some((v) =>
      Array.isArray(v) ? v.length > 0 : v !== null && v !== '',
    ),
  );

  ngOnInit(): void {
    const c = this.form().controls;

    this.advancedOpen = [
      c.supplier_id,
      c.contract_type,
      c.procedure_type,
      c.cpv,
      c.nuts,
      c.value_from,
      c.value_to,
      c.single_bid,
    ].some(({ value }) =>
      Array.isArray(value) ? value.length > 0 : value !== null && value !== '',
    );
  }

  protected reset(): void {
    this.form().reset({
      search: '',
      buyer_id: '',
      conclusion_from: '',
      conclusion_to: '',
      has_url: [],
      has_tenders: [],
      only_current: [],
      supplier_id: '',
      contract_type: [],
      procedure_type: [],
      cpv: '',
      nuts: '',
      value_from: null,
      value_to: null,
      single_bid: null,
    });
  }
}

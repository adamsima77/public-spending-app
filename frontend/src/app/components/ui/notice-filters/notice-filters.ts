import { ChangeDetectionStrategy, Component, input, OnInit } from '@angular/core';
import { ReactiveFormsModule } from '@angular/forms';
import { MatSlideToggleModule } from '@angular/material/slide-toggle';
import { NoticeFilterForm } from '@shared/models/notices.model';
import { FilterOption } from '@shared/ui/filters/models/filter-option.model';
import { FilterBar } from '@shared/ui/filters/filter-bar/filter-bar';
import { FilterSelect } from '@shared/ui/filters/filter-select/filter-select';
import { SearchField } from '@shared/ui/filters/search-field/search-field';
import { FilterDateRange } from '@shared/ui/filters/filter-date-range/filter-date-range';
import { NoticeAdvancedFilters } from '@components/ui/notice-advanced-filters/notice-advanced-filters';
import { FilterLookup } from '@shared/ui/filters/models/filter-lookup.model';
import { AccordionPanel } from '@shared/ui/accordion/accordion-panel/accordion-panel';

@Component({
  imports: [
    ReactiveFormsModule,
    MatSlideToggleModule,
    FilterBar,
    SearchField,
    FilterSelect,
    FilterDateRange,
    NoticeAdvancedFilters,
    AccordionPanel,
  ],
  selector: 'app-notice-filters',
  styleUrl: './notice-filters.scss',
  templateUrl: './notice-filters.html',
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class NoticeFilters implements OnInit {
  readonly form = input.required<NoticeFilterForm>();
  readonly noticeTypes = input.required<readonly FilterOption[]>();
  readonly formTypes = input.required<readonly FilterOption[]>();
  readonly hasActive = input(false);
  readonly contractTypes = input.required<readonly FilterOption[]>();
  readonly procedureTypes = input.required<readonly FilterOption[]>();
  readonly buyers = input.required<FilterLookup>();
  readonly suppliers = input.required<FilterLookup>();
  readonly cpv = input.required<FilterLookup>();
  readonly nuts = input.required<FilterLookup>();
  protected advancedOpen = false;

  ngOnInit(): void {
    const c = this.form().controls;

    this.advancedOpen = [
      c.contract_type,
      c.procedure_type,
      c.cpv,
      c.nuts,
      c.buyer_id,
      c.supplier_id,
      c.value_from,
      c.value_to,
      c.eu_funded,
      c.single_bid,
      c.has_contract,
    ].some(({ value }) =>
      Array.isArray(value) ? value.length > 0 : value !== null && value !== '',
    );
  }

  protected reset(): void {
    this.form().reset({
      search: '',
      notice_type: [],
      form_type: [],
      procedure_id: null,
      is_latest: null,
      published_from: '',
      published_to: '',
      cpv: '',
      nuts: '',
      contract_type: [],
      procedure_type: [],
      value_from: null,
      value_to: null,
      buyer_id: '',
      supplier_id: '',
      eu_funded: null,
      single_bid: null,
      has_contract: null,
    });
  }
}

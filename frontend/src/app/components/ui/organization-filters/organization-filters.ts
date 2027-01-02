import { ChangeDetectionStrategy, Component, input, OnInit } from '@angular/core';
import { AccordionPanel } from '@shared/ui/accordion/accordion-panel/accordion-panel';
import { OrganizationFilterForm } from '@shared/models/organizations.model';
import { FilterBar } from '@shared/ui/filters/filter-bar/filter-bar';
import { SearchField } from '@shared/ui/filters/search-field/search-field';
import { FilterSelect } from '@shared/ui/filters/filter-select/filter-select';
import { FilterChips } from '@shared/ui/filters/filter-chips/filter-chips';
import { FilterOption } from '@shared/ui/filters/models/filter-option.model';
import { FilterLookup } from '@shared/ui/filters/models/filter-lookup.model';
import { OrganizationAdvancedFilters } from '@components/ui/organization-advanced-filters/organization-advanced-filters';

@Component({
  selector: 'app-organization-filters',
  imports: [
    FilterBar,
    SearchField,
    FilterSelect,
    FilterChips,
    AccordionPanel,
    OrganizationAdvancedFilters,
  ],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './organization-filters.html',
})
export class OrganizationFilters implements OnInit {
  readonly form = input.required<OrganizationFilterForm>();
  readonly countries = input.required<readonly FilterOption[]>();
  readonly companySizes = input.required<readonly FilterOption[]>();
  readonly roles = input.required<readonly FilterOption[]>();
  readonly contractTypes = input.required<readonly FilterOption[]>();
  readonly buyers = input.required<FilterLookup>();
  readonly suppliers = input.required<FilterLookup>();
  readonly cpv = input.required<FilterLookup>();
  readonly nuts = input.required<FilterLookup>();
  readonly hasActive = input(false);

  protected advancedOpen = false;

  ngOnInit(): void {
    const v = this.form().getRawValue();

    this.advancedOpen = [
      v.contract_type.length,
      v.cpv,
      v.nuts,
      v.buyer_id,
      v.supplier_id,
      v.value_from !== null,
      v.value_to !== null,
      v.wins_from !== null,
      v.wins_to !== null,
      v.single_bid !== null,
    ].some(Boolean);
  }

  protected reset(): void {
    this.form().reset({
      search: '',
      country: [],
      company_size: [],
      role: [],
      nuts: '',
      cpv: '',
      contract_type: [],
      buyer_id: '',
      supplier_id: '',
      value_from: null,
      value_to: null,
      wins_from: null,
      wins_to: null,
      single_bid: null,
    });
  }
}

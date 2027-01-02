import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { OrganizationFilterForm } from '@shared/models/organizations.model';
import { FilterOption } from '@shared/ui/filters/models/filter-option.model';
import { FilterSelect } from '@shared/ui/filters/filter-select/filter-select';
import { FilterAutocomplete } from '@shared/ui/filters/filter-autocomplete/filter-autocomplete';
import { FilterRangeSlider } from '@shared/ui/filters/filter-range-slider/filter-range-slider';
import { FilterBoolean } from '@shared/ui/filters/filter-boolean/filter-boolean';
import { FilterLookup } from '@shared/ui/filters/models/filter-lookup.model';

@Component({
  imports: [FilterSelect, FilterAutocomplete, FilterRangeSlider, FilterBoolean],
  selector: 'app-organization-advanced-filters',
  styleUrl: './organization-advanced-filters.scss',
  templateUrl: './organization-advanced-filters.html',
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class OrganizationAdvancedFilters {
  readonly form = input.required<OrganizationFilterForm>();
  readonly buyers = input.required<FilterLookup>();
  readonly suppliers = input.required<FilterLookup>();
  readonly cpv = input.required<FilterLookup>();
  readonly nuts = input.required<FilterLookup>();
  readonly contractTypes = input.required<readonly FilterOption[]>();

  protected readonly formatEur = (v: number): string =>
    `${new Intl.NumberFormat('sk-SK').format(v)} €`;

  protected readonly formatCount = (v: number): string => new Intl.NumberFormat('sk-SK').format(v);
}

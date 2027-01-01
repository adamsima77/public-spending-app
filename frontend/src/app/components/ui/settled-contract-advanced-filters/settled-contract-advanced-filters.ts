import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { ReactiveFormsModule } from '@angular/forms';
import { SettledContractFilterForm } from '@shared/models/settled-contracts.model';
import { FilterOption } from '@shared/ui/filters/models/filter-option.model';
import { FilterLookup } from '@shared/ui/filters/models/filter-lookup.model';
import { FilterSelect } from '@shared/ui/filters/filter-select/filter-select';
import { FilterAutocomplete } from '@shared/ui/filters/filter-autocomplete/filter-autocomplete';
import { FilterRangeSlider } from '@shared/ui/filters/filter-range-slider/filter-range-slider';
import { FilterBoolean } from '@shared/ui/filters/filter-boolean/filter-boolean';

@Component({
  imports: [
    ReactiveFormsModule,
    FilterSelect,
    FilterAutocomplete,
    FilterRangeSlider,
    FilterBoolean,
  ],
  selector: 'app-settled-contract-advanced-filters',
  styleUrl: '../notice-advanced-filters/notice-advanced-filters.scss',
  templateUrl: './settled-contract-advanced-filters.html',
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class SettledContractAdvancedFilters {
  readonly form = input.required<SettledContractFilterForm>();
  readonly contractTypes = input.required<readonly FilterOption[]>();
  readonly procedureTypes = input.required<readonly FilterOption[]>();
  readonly suppliers = input.required<FilterLookup>();
  readonly cpv = input.required<FilterLookup>();
  readonly nuts = input.required<FilterLookup>();

  protected readonly formatEur = (v: number): string =>
    `${new Intl.NumberFormat('sk-SK').format(v)} €`;
}

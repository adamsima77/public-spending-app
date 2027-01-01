import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { ReactiveFormsModule } from '@angular/forms';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { NoticeFilterForm } from '@shared/models/notices.model';
import { FilterOption } from '@shared/ui/filters/models/filter-option.model';
import { FilterSelect } from '@shared/ui/filters/filter-select/filter-select';
import { FilterAutocomplete } from '@shared/ui/filters/filter-autocomplete/filter-autocomplete';
import { FilterRangeSlider } from '@shared/ui/filters/filter-range-slider/filter-range-slider';
import { FilterBoolean } from '@shared/ui/filters/filter-boolean/filter-boolean';
import { FilterLookup } from '@shared/ui/filters/models/filter-lookup.model';

@Component({
  imports: [
    ReactiveFormsModule,
    MatFormFieldModule,
    MatInputModule,
    MatSelectModule,
    FilterSelect,
    FilterAutocomplete,
    FilterRangeSlider,
    FilterBoolean,
  ],
  selector: 'app-notice-advanced-filters',
  styleUrl: './notice-advanced-filters.scss',
  templateUrl: './notice-advanced-filters.html',
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class NoticeAdvancedFilters {
  readonly form = input.required<NoticeFilterForm>();
  readonly buyers = input.required<FilterLookup>();
  readonly suppliers = input.required<FilterLookup>();
  readonly cpv = input.required<FilterLookup>();
  readonly nuts = input.required<FilterLookup>();
  protected readonly formatEur = (v: number): string =>
    `${new Intl.NumberFormat('sk-SK').format(v)} €`;

  readonly contractTypes = input.required<readonly FilterOption[]>();
  readonly procedureTypes = input.required<readonly FilterOption[]>();
}

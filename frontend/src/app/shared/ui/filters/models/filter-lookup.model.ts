import { Signal } from '@angular/core';
import { FilterOption } from './filter-option.model';

export interface FilterLookup {
  options: Signal<FilterOption[]>;
  selected: Signal<FilterOption | null>;
  onQuery: (query: string) => void;
}

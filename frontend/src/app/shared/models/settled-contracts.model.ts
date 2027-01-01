import { FormControl, FormGroup } from '@angular/forms';
import { SettledContractIndex$Params, SettledContractResource } from '@generated';
import { PageParams } from '@shared/config/tables/models/paginated.model';
import { Signal } from '@angular/core';
import { FilterOption } from '@shared/ui/filters/models/filter-option.model';

export type SettledContract = SettledContractResource;

export type SettledContractSort = NonNullable<SettledContractIndex$Params['sort']>;

export interface SettledContractFilterValues {
  search: string;
  buyer_id: string;
  conclusion_from: string | Date | null;
  conclusion_to: string | Date | null;
  has_url: string[];
  has_tenders: string[];
  only_current: string[];
  supplier_id: string;
  contract_type: string[];
  procedure_type: string[];
  cpv: string;
  nuts: string;
  value_from: number | null;
  value_to: number | null;
  single_bid: boolean | null;
}

export type SettledContractFilterForm = FormGroup<{
  search: FormControl<string>;
  buyer_id: FormControl<string>;
  conclusion_from: FormControl<string | Date | null>;
  conclusion_to: FormControl<string | Date | null>;
  has_url: FormControl<string[]>;
  has_tenders: FormControl<string[]>;
  only_current: FormControl<string[]>;
  supplier_id: FormControl<string>;
  contract_type: FormControl<string[]>;
  procedure_type: FormControl<string[]>;
  cpv: FormControl<string>;
  nuts: FormControl<string>;
  value_from: FormControl<number | null>;
  value_to: FormControl<number | null>;
  single_bid: FormControl<boolean | null>;
}>;

export type SettledContractFilterParams = Pick<
  SettledContractIndex$Params,
  | 'search'
  | 'buyer_id'
  | 'conclusion_from'
  | 'conclusion_to'
  | 'has_url'
  | 'has_tenders'
  | 'only_current'
  | 'supplier_id'
  | 'contract_type[]'
  | 'procedure_type[]'
  | 'cpv'
  | 'nuts'
  | 'value_from'
  | 'value_to'
  | 'single_bid'
>;

export interface BuyerFilter {
  options: Signal<FilterOption[]>;
  selected: Signal<FilterOption | null>;
  onQuery: (query: string) => void;
}

export type SettledContractQueryParams = PageParams<SettledContractSort> &
  SettledContractFilterParams;

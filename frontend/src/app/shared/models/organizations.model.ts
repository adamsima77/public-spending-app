import { OrganizationResource, V1OrganizationsIndex$Params } from '@generated';
import { PageParams } from '@shared/config/tables/models/paginated.model';
import { FormControl, FormGroup } from '@angular/forms';

export type Organization = OrganizationResource;

export type OrganizationSort = NonNullable<V1OrganizationsIndex$Params['sort']>;

export type OrganizationQueryParams = PageParams<OrganizationSort> &
  Partial<V1OrganizationsIndex$Params>;

export type OrganizationFilterParams = Pick<
  V1OrganizationsIndex$Params,
  | 'search'
  | 'country[]'
  | 'company_size[]'
  | 'role[]'
  | 'nuts'
  | 'cpv'
  | 'contract_type[]'
  | 'buyer_id'
  | 'supplier_id'
  | 'value_from'
  | 'value_to'
  | 'wins_from'
  | 'wins_to'
  | 'single_bid'
>;

export type OrganizationRole = NonNullable<V1OrganizationsIndex$Params['role[]']>[number];

export interface OrganizationFilterValues {
  search: string;
  country: string[];
  company_size: string[];
  role: OrganizationRole[];
  nuts: string;
  cpv: string;
  contract_type: string[];
  buyer_id: string;
  supplier_id: string;
  value_from: number | null;
  value_to: number | null;
  wins_from: number | null;
  wins_to: number | null;
  single_bid: boolean | null;
}

export type OrganizationFilterForm = FormGroup<{
  [K in keyof OrganizationFilterValues]: FormControl<OrganizationFilterValues[K]>;
}>;

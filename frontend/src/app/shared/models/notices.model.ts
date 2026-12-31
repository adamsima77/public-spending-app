import { FormControl, FormGroup } from '@angular/forms';
import { NoticeResource } from '@generated';
import { PageParams } from '@shared/config/tables/models/paginated.model';

export type Notice = NoticeResource;

export type NoticeSort = 'title' | 'notice_id' | 'notice_type' | 'published_at' | 'issue_date';

export interface NoticeFilterValues {
  search: string;
  notice_type: string[];
  form_type: string[];
  procedure_id: number | null;
  is_latest: boolean | null;
  published_from: string | Date | null;
  published_to: string | Date | null;
  cpv: string;
  nuts: string;
  contract_type: string[];
  procedure_type: string[];
  value_from: number | null;
  value_to: number | null;
  buyer_id: string;
  supplier_id: string;
  eu_funded: boolean | null;
  single_bid: boolean | null;
  has_contract: boolean | null;
}

export type NoticeFilterForm = FormGroup<{
  search: FormControl<string>;
  notice_type: FormControl<string[]>;
  form_type: FormControl<string[]>;
  procedure_id: FormControl<number | null>;
  is_latest: FormControl<boolean | null>;
  published_from: FormControl<string | Date | null>;
  published_to: FormControl<string | Date | null>;
  cpv: FormControl<string>;
  nuts: FormControl<string>;
  contract_type: FormControl<string[]>;
  procedure_type: FormControl<string[]>;
  value_from: FormControl<number | null>;
  value_to: FormControl<number | null>;
  buyer_id: FormControl<string>;
  supplier_id: FormControl<string>;
  eu_funded: FormControl<boolean | null>;
  single_bid: FormControl<boolean | null>;
  has_contract: FormControl<boolean | null>;
}>;

export interface NoticeFilterParams {
  search?: string;
  'notice_type[]'?: string[];
  'form_type[]'?: string[];
  procedure_id?: number;
  is_latest?: boolean;
  published_from?: string;
  published_to?: string;
  cpv?: string;
  nuts?: string;
  'contract_type[]'?: string[];
  'procedure_type[]'?: string[];
  value_from?: number;
  value_to?: number;
  buyer_id?: number;
  supplier_id?: number;
  eu_funded?: boolean;
  single_bid?: boolean;
  has_contract?: boolean;
}

export type NoticeQueryParams = PageParams<NoticeSort> & NoticeFilterParams;

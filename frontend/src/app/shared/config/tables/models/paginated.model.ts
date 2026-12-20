import { V1OrganizationsIndex$Params } from '@generated';

export type PageSize = Exclude<NonNullable<V1OrganizationsIndex$Params['per_page']>, null>;

export interface PageMeta {
  total: number;
  currentPage: number;
  perPage: number;
  lastPage: number;
}

export interface Paginated<T> {
  data: T[];
  meta: PageMeta;
}

export interface PageParams<TSort extends string = string> {
  page: number;
  per_page: PageSize;
  sort?: TSort | null;
  direction?: 'asc' | 'desc' | null;
}

export function toPageSize(value: unknown, fallback: PageSize = 25): PageSize {
  const parsed =
    typeof value === 'number' ? value : typeof value === 'string' ? Number(value) : NaN;

  switch (parsed) {
    case 5:
    case 10:
    case 25:
    case 50:
    case 100:
      return parsed;
    default:
      return fallback;
  }
}

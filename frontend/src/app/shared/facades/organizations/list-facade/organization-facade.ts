import { computed, effect, inject, Service, Signal, linkedSignal } from '@angular/core';
import { ActivatedRoute, ParamMap, Params, Router } from '@angular/router';
import { takeUntilDestroyed, toSignal, rxResource } from '@angular/core/rxjs-interop';
import { FormControl, FormGroup } from '@angular/forms';
import { Observable } from 'rxjs';
import { debounceTime, distinctUntilChanged, filter, map } from 'rxjs';
import { OrganizationKpisResponse } from '@shared/facades/organizations/models/organization-kpi.model';
import { NoticeFacade } from '@shared/facades/notices/notice-facade';
import { OrganizationService, OrganizationKpisResource, FilterService } from '@generated';
import {
  Organization,
  OrganizationFilterForm,
  OrganizationFilterParams,
  OrganizationFilterValues,
  OrganizationQueryParams,
  OrganizationRole,
  OrganizationSort,
} from '@shared/models/organizations.model';
import { PageHeaderKpi } from '@shared/ui/layout/page-header/models/page-header.model';
import { PageParams, Paginated } from '@shared/config/tables/models/paginated.model';
import { FilterOption } from '@shared/ui/filters/models/filter-option.model';
import { FilterLookup } from '@shared/ui/filters/models/filter-lookup.model';
import { filtersEqual } from '@shared/utils/filters-equal.util';
import { KPI_PLACEHOLDER } from '@shared/ui/layout/page-header/models/page-header.model';

@Service()
export class OrganizationFacade {
  private readonly organizationService = inject(OrganizationService);
  private readonly filterService = inject(FilterService);
  private readonly noticeFacade = inject(NoticeFacade);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private readonly kpisResource = rxResource({
    stream: () => this.getOrganizationKpis(),
  });

  private readonly kpisState = {
    kpis: computed(() => (this.kpisResource.hasValue() ? this.kpisResource.value() : undefined)),
    loading: this.kpisResource.isLoading,
    error: computed(() => this.kpisResource.error() !== undefined),
    reload: () => this.kpisResource.reload(),
  };

  // Lookupy používajú rovnaké query parametre (cpv, nuts, buyer_id, supplier_id) ako oznámenia.
  public connectBuyers(): FilterLookup {
    return this.noticeFacade.connectBuyers();
  }

  public connectSuppliers(): FilterLookup {
    return this.noticeFacade.connectSuppliers();
  }

  public connectCpvCodes(): FilterLookup {
    return this.noticeFacade.connectCpvCodes();
  }

  public connectNutCodes(): FilterLookup {
    return this.noticeFacade.connectNutCodes();
  }

  public getContractTypes(): Observable<FilterOption[]> {
    return this.noticeFacade.getContractTypes();
  }

  public getInitialFilterValues(): OrganizationFilterForm {
    const v = this.readFilters(this.route.snapshot.queryParamMap);
    const text = (value: string): FormControl<string> =>
      new FormControl(value, { nonNullable: true });
    const list = (value: string[]): FormControl<string[]> =>
      new FormControl(value, { nonNullable: true });

    return new FormGroup({
      search: text(v.search),
      country: list(v.country),
      company_size: list(v.company_size),
      role: new FormControl(v.role, { nonNullable: true }),
      nuts: text(v.nuts),
      cpv: text(v.cpv),
      contract_type: list(v.contract_type),
      buyer_id: text(v.buyer_id),
      supplier_id: text(v.supplier_id),
      value_from: new FormControl(v.value_from),
      value_to: new FormControl(v.value_to),
      wins_from: new FormControl(v.wins_from),
      wins_to: new FormControl(v.wins_to),
      single_bid: new FormControl(v.single_bid),
    });
  }

  public connectOrganizations(
    pageState: Signal<PageParams<OrganizationSort>>,
    filterForm: OrganizationFilterForm,
  ): {
    organizations: Signal<Paginated<Organization> | undefined>;
    loading: Signal<boolean>;
    error: Signal<boolean>;
    reload: () => boolean;
    hasActiveFilters: Signal<boolean>;
  } {
    const queryFilters = toSignal(
      this.route.queryParamMap.pipe(
        map((params) => this.readFilters(params)),
        distinctUntilChanged(filtersEqual),
      ),
      { requireSync: true },
    );

    effect(() => {
      const filters = queryFilters();

      if (!filtersEqual(filters, this.normalizeFilterValues(filterForm.getRawValue()))) {
        filterForm.reset(filters, { emitEvent: false });
      }
    });

    filterForm.valueChanges
      .pipe(
        map((value) => this.normalizeFilterValues(value)),
        debounceTime(250),
        filter((value) => !filtersEqual(value, queryFilters())),
        takeUntilDestroyed(),
      )
      .subscribe((value) => {
        void this.router.navigate([], {
          queryParams: this.toQueryParams(value),
          queryParamsHandling: 'merge',
        });
      });

    const filterParams = computed(() => this.toFilterParams(queryFilters()));
    const requestParams = computed<OrganizationQueryParams>(() => ({
      ...pageState(),
      ...filterParams(),
    }));

    const organizationsResource = rxResource({
      params: requestParams,
      stream: ({ params }) => this.getAllOrganizations(params),
    });

    const organizations = linkedSignal<
      Paginated<Organization> | undefined,
      Paginated<Organization> | undefined
    >({
      source: () => (organizationsResource.hasValue() ? organizationsResource.value() : undefined),
      computation: (value, previous) => value ?? previous?.value,
    });

    return {
      organizations,
      loading: organizationsResource.isLoading,
      error: computed(() => organizationsResource.error() !== undefined),
      reload: () => organizationsResource.reload(),
      hasActiveFilters: computed(() => {
        const values: unknown[] = Object.values(filterParams());

        return values.some((v) => v !== undefined);
      }),
    };
  }

  public getOrganizationKpis(): Observable<OrganizationKpisResource> {
    const response$: Observable<OrganizationKpisResponse> =
      this.organizationService.v1OrganizationKpis();

    return response$.pipe(map(({ data }) => data));
  }

  public connectKpis(): typeof this.kpisState {
    return this.kpisState;
  }

  public getAllOrganizations(params: OrganizationQueryParams): Observable<Paginated<Organization>> {
    return this.organizationService.v1OrganizationsIndex(params).pipe(
      map(({ data, meta }) => ({
        data,
        meta: {
          total: meta.total,
          currentPage: meta.current_page,
          perPage: meta.per_page,
          lastPage: meta.last_page,
        },
      })),
    );
  }

  public toKpiCards(kpis?: OrganizationKpisResource): PageHeaderKpi[] {
    const nf = new Intl.NumberFormat('sk-SK');
    const count = (value?: number): string =>
      value === undefined ? KPI_PLACEHOLDER : nf.format(value);
    const smePct = kpis?.sme_suppliers_pct;

    return [
      { label: 'Organizácie', value: count(kpis?.total_organizations), icon: 'business' },
      { label: 'Obstarávatelia', value: count(kpis?.buyers), icon: 'account_balance' },
      { label: 'Dodávatelia', value: count(kpis?.suppliers), icon: 'local_shipping' },
      { label: 'Krajiny', value: count(kpis?.countries), icon: 'public' },
      {
        label: 'Podiel MSP medzi dodávateľmi',
        value: smePct === undefined || smePct === null ? KPI_PLACEHOLDER : `${smePct.toString()} %`,
        icon: 'storefront',
      },
    ];
  }

  public getCompanySizes(): Observable<FilterOption[]> {
    return this.filterService.v1CodelistsCompanySizes().pipe(
      map(({ data }) =>
        data.map(({ code, label_sk: label }) => ({
          value: code,
          label,
        })),
      ),
    );
  }

  public getOrganizationCountries(): Observable<FilterOption[]> {
    return this.filterService.v1CodelistsOrganizationCountries().pipe(
      map(({ data }) =>
        data.map(({ name }) => ({
          value: name,
          label: name,
        })),
      ),
    );
  }

  private readFilters(params: ParamMap): OrganizationFilterValues {
    return {
      search: params.get('search') ?? '',
      country: this.queryValues('country', params),
      company_size: this.queryValues('company_size', params),
      role: this.queryValues('role', params) as OrganizationRole[],
      nuts: params.get('nuts') ?? '',
      cpv: params.get('cpv') ?? '',
      contract_type: this.queryValues('contract_type', params),
      buyer_id: params.get('buyer_id') ?? '',
      supplier_id: params.get('supplier_id') ?? '',
      value_from: this.queryNumber('value_from', params),
      value_to: this.queryNumber('value_to', params),
      wins_from: this.queryNumber('wins_from', params),
      wins_to: this.queryNumber('wins_to', params),
      single_bid: params.get('single_bid') === 'true' ? true : null,
    };
  }

  private toQueryParams(v: OrganizationFilterValues): Params {
    return {
      search: v.search || null,
      country: v.country.length ? v.country : null,
      company_size: v.company_size.length ? v.company_size : null,
      role: v.role.length ? v.role : null,
      nuts: v.nuts || null,
      cpv: v.cpv || null,
      contract_type: v.contract_type.length ? v.contract_type : null,
      buyer_id: v.buyer_id || null,
      supplier_id: v.supplier_id || null,
      value_from: v.value_from,
      value_to: v.value_to,
      wins_from: v.wins_from,
      wins_to: v.wins_to,
      single_bid: v.single_bid,
      page: null,
    };
  }

  private toFilterParams(v: OrganizationFilterValues): OrganizationFilterParams {
    const nuts = v.nuts.toUpperCase();
    const range = (from: number | null, to: number | null): [number?, number?] => {
      const min = from !== null && from >= 0 ? from : undefined;
      const max = to !== null && to >= (min ?? 0) ? to : undefined;

      return [min, max];
    };
    const [valueFrom, valueTo] = range(v.value_from, v.value_to);
    const [winsFrom, winsTo] = range(v.wins_from, v.wins_to);

    return {
      search: v.search || undefined,
      'country[]': v.country.length ? v.country : undefined,
      'company_size[]': v.company_size.length ? v.company_size : undefined,
      'role[]': v.role.length ? v.role : undefined,
      nuts: /^[A-Z0-9]{1,5}$/.test(nuts) ? nuts : undefined,
      cpv: /^\d{2,8}$/.test(v.cpv) ? v.cpv : undefined,
      'contract_type[]': v.contract_type.length ? v.contract_type : undefined,
      buyer_id: Number(v.buyer_id) || undefined,
      supplier_id: Number(v.supplier_id) || undefined,
      value_from: valueFrom,
      value_to: valueTo,
      wins_from: winsFrom,
      wins_to: winsTo,
      single_bid: v.single_bid ?? undefined,
    };
  }

  private normalizeFilterValues(
    value: Partial<OrganizationFilterValues>,
  ): OrganizationFilterValues {
    return {
      search: value.search ?? '',
      country: value.country ?? [],
      company_size: value.company_size ?? [],
      role: value.role ?? [],
      nuts: value.nuts?.trim() ?? '',
      cpv: value.cpv?.trim() ?? '',
      contract_type: value.contract_type ?? [],
      buyer_id: value.buyer_id ?? '',
      supplier_id: value.supplier_id ?? '',
      value_from: value.value_from ?? null,
      value_to: value.value_to ?? null,
      wins_from: value.wins_from ?? null,
      wins_to: value.wins_to ?? null,
      single_bid: value.single_bid ?? null,
    };
  }

  private queryNumber(
    key: 'value_from' | 'value_to' | 'wins_from' | 'wins_to',
    params: ParamMap,
  ): number | null {
    const raw = params.get(key);
    const parsed = Number(raw);

    return raw && Number.isFinite(parsed) ? parsed : null;
  }

  private queryValues(
    key: 'country' | 'company_size' | 'role' | 'contract_type',
    params: ParamMap,
  ): string[] {
    return params.getAll(key).length ? params.getAll(key) : params.getAll(`${key}[]`);
  }
}

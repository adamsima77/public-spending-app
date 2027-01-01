import { computed, effect, inject, linkedSignal, Service, signal, Signal } from '@angular/core';
import { ActivatedRoute, Router, Params, ParamMap } from '@angular/router';
import { rxResource, takeUntilDestroyed, toObservable, toSignal } from '@angular/core/rxjs-interop';
import { FormControl, FormGroup } from '@angular/forms';
import {
  debounceTime,
  distinctUntilChanged,
  map,
  Observable,
  switchMap,
  of,
  catchError,
  timer,
  filter,
  tap,
} from 'rxjs';
import {
  SettledContractService,
  SettledContractKpiResource,
  CpvCodeResource,
  NutCodeResource,
} from '@generated';
import {
  BuyerFilter,
  SettledContract,
  SettledContractFilterForm,
  SettledContractFilterParams,
  SettledContractFilterValues,
  SettledContractQueryParams,
  SettledContractSort,
} from '@shared/models/settled-contracts.model';
import { PageHeaderKpi } from '@shared/ui/layout/page-header/models/page-header.model';
import { PageParams, Paginated } from '@shared/config/tables/models/paginated.model';
import { FilterOption } from '@shared/ui/filters/models/filter-option.model';
import { FilterLookup } from '@shared/ui/filters/models/filter-lookup.model';
import { FilterService } from '@generated';
import { filtersEqual } from '@shared/utils/filters-equal.util';
import { KPI_PLACEHOLDER } from '@shared/ui/layout/page-header/models/page-header.model';

@Service()
export class SettledContractFacade {
  private readonly settledContractService = inject(SettledContractService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private readonly filterService = inject(FilterService);
  private readonly kpisResource = rxResource({
    stream: () => this.getSettledContractKpis(),
  });

  private readonly kpisState = {
    kpis: computed(() => (this.kpisResource.hasValue() ? this.kpisResource.value() : undefined)),
    loading: this.kpisResource.isLoading,
    error: computed(() => this.kpisResource.error() !== undefined),
    reload: () => this.kpisResource.reload(),
  };

  public getInitialFilterValues(): SettledContractFilterForm {
    const v = this.readFilters(this.route.snapshot.queryParamMap);
    const text = (value: string): FormControl<string> =>
      new FormControl(value, { nonNullable: true });
    const list = (value: string[]): FormControl<string[]> =>
      new FormControl(value, { nonNullable: true });

    return new FormGroup({
      search: text(v.search),
      buyer_id: text(v.buyer_id),
      conclusion_from: new FormControl<string | Date | null>(v.conclusion_from, {
        nonNullable: true,
      }),
      conclusion_to: new FormControl<string | Date | null>(v.conclusion_to, {
        nonNullable: true,
      }),
      has_url: list(v.has_url),
      has_tenders: list(v.has_tenders),
      only_current: list(v.only_current),
      supplier_id: text(v.supplier_id),
      contract_type: list(v.contract_type),
      procedure_type: list(v.procedure_type),
      cpv: text(v.cpv),
      nuts: text(v.nuts),
      value_from: new FormControl(v.value_from),
      value_to: new FormControl(v.value_to),
      single_bid: new FormControl(v.single_bid),
    });
  }

  public connectSettledContracts(
    pageState: Signal<PageParams<SettledContractSort>>,
    filterForm: SettledContractFilterForm,
  ): {
    settledContracts: Signal<Paginated<SettledContract> | undefined>;
    loading: Signal<boolean>;
    error: Signal<boolean>;
    reload: () => boolean;
    hasActiveFilters: Signal<boolean>;
    buyers: BuyerFilter;
    suppliers: FilterLookup;
    cpv: FilterLookup;
    nuts: FilterLookup;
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
        tap((value) => {
          void this.router.navigate([], {
            queryParams: this.toQueryParams(value),
            queryParamsHandling: 'merge',
          });
        }),
        takeUntilDestroyed(),
      )
      .subscribe();

    const buyerId = computed(() => queryFilters().buyer_id);
    const buyerQuery = signal('');

    const buyerOptionsResource = rxResource({
      params: buyerQuery,
      stream: ({ params }) =>
        timer(250).pipe(
          switchMap(() => this.getBuyers(params, buyerId() ? Number(buyerId()) : null)),
        ),
    });

    const buyerOptions = linkedSignal<FilterOption[] | undefined, FilterOption[]>({
      source: buyerOptionsResource.value,
      computation: (value, previous) => value ?? previous?.value ?? [],
    });

    const selectedBuyerResource = rxResource({
      params: () => buyerId() || undefined,
      stream: ({ params: id }) =>
        this.getBuyers('', Number(id)).pipe(
          map((opts) => opts.find((o) => o.value === id) ?? null),
        ),
    });

    const selectedBuyer = linkedSignal<FilterOption | null | undefined, FilterOption | null>({
      source: selectedBuyerResource.value,
      computation: (value, previous) => (buyerId() ? (value ?? previous?.value ?? null) : null),
    });

    const buyers: BuyerFilter = {
      options: buyerOptions,
      selected: selectedBuyer,
      onQuery: (query) => {
        buyerQuery.set(query);
      },
    };

    const suppliers = this.createSupplierLookup(computed(() => queryFilters().supplier_id));
    const cpv = this.createCodeLookup(
      computed(() => queryFilters().cpv),
      (params) => this.filterService.v1CodelistsCpvCodes(params),
    );
    const nuts = this.createCodeLookup(
      computed(() => queryFilters().nuts),
      (params) => this.filterService.v1CodelistsNutCodes(params),
    );

    const filterParams = computed(() => this.toFilterParams(queryFilters()));
    const requestParams = computed<SettledContractQueryParams>(() => ({
      ...pageState(),
      ...filterParams(),
    }));

    const settledContractsResource = rxResource({
      params: requestParams,
      stream: ({ params }) => this.getAllSettledContracts(params),
    });

    const settledContracts = linkedSignal<
      Paginated<SettledContract> | undefined,
      Paginated<SettledContract> | undefined
    >({
      source: () =>
        settledContractsResource.hasValue() ? settledContractsResource.value() : undefined,
      computation: (value, previous) => value ?? previous?.value,
    });

    return {
      settledContracts,
      loading: settledContractsResource.isLoading,
      error: computed(() => settledContractsResource.error() !== undefined),
      reload: () => settledContractsResource.reload(),
      hasActiveFilters: computed(() =>
        Object.values(queryFilters()).some((value) =>
          Array.isArray(value) ? value.length > 0 : value !== null && value !== '',
        ),
      ),
      buyers,
      suppliers,
      cpv,
      nuts,
    };
  }

  private createCodeLookup(
    selectedCode: Signal<string>,
    load: (params: { search?: string; selected_code?: string }) => Observable<{
      data: (CpvCodeResource | NutCodeResource)[];
    }>,
  ): FilterLookup {
    const query = signal('');
    const search = toSignal(toObservable(query).pipe(debounceTime(250)), { initialValue: '' });

    const resource = rxResource({
      params: () => ({
        search: search() || undefined,
        selected_code: selectedCode() || undefined,
      }),
      stream: ({ params }) =>
        load(params).pipe(
          map(({ data }) =>
            data.map(({ code, name_sk: nameSk }) => ({
              value: code,
              label: `${code} — ${nameSk}`,
            })),
          ),
        ),
    });

    const options = linkedSignal<FilterOption[] | undefined, FilterOption[]>({
      source: () => (resource.hasValue() ? resource.value() : undefined),
      computation: (value, previous) => value ?? previous?.value ?? [],
    });

    const selected = computed(() => options().find((o) => o.value === selectedCode()) ?? null, {
      equal: (a, b) => a?.value === b?.value,
    });

    return { options, selected, onQuery: (q) => query.set(q) };
  }

  private createSupplierLookup(supplierId: Signal<string>): FilterLookup {
    const query = signal('');
    const search = toSignal(toObservable(query).pipe(debounceTime(250)), { initialValue: '' });

    const resource = rxResource({
      params: () => ({
        search: search() || undefined,
        selected_id: Number(supplierId()) || undefined,
      }),
      stream: ({ params }) =>
        this.filterService.v1CodelistsSuppliers(params).pipe(
          map(({ data }) => data.map(({ id, name }) => ({ value: id, label: name }))),
          catchError(() => of([])),
        ),
    });

    const options = linkedSignal<FilterOption[] | undefined, FilterOption[]>({
      source: () => (resource.hasValue() ? resource.value() : undefined),
      computation: (value, previous) => value ?? previous?.value ?? [],
    });

    const selected = computed(() => options().find((o) => o.value === supplierId()) ?? null, {
      equal: (a, b) => a?.value === b?.value,
    });

    return { options, selected, onQuery: (q) => query.set(q) };
  }

  private readFilters(params: ParamMap): SettledContractFilterValues {
    const list = (key: 'contract_type' | 'procedure_type'): string[] =>
      params.getAll(key).length ? params.getAll(key) : params.getAll(`${key}[]`);
    const number = (key: 'value_from' | 'value_to'): number | null => {
      const raw = params.get(key);
      const parsed = Number(raw);

      return raw && Number.isFinite(parsed) ? parsed : null;
    };
    const singleBid = params.get('single_bid');

    return {
      search: params.get('search') ?? '',
      buyer_id: params.get('buyer_id') ?? '',
      conclusion_from: params.get('conclusion_from') ?? '',
      conclusion_to: params.get('conclusion_to') ?? '',
      has_url: params.getAll('has_url'),
      has_tenders: params.getAll('has_tenders'),
      only_current: params.getAll('only_current'),
      supplier_id: params.get('supplier_id') ?? '',
      contract_type: list('contract_type'),
      procedure_type: list('procedure_type'),
      cpv: params.get('cpv') ?? '',
      nuts: params.get('nuts') ?? '',
      value_from: number('value_from'),
      value_to: number('value_to'),
      single_bid: singleBid === 'true' || singleBid === '1' ? true : null,
    };
  }

  private toQueryParams(v: SettledContractFilterValues): Params {
    return {
      search: this.emptyToNull(v.search),
      buyer_id: this.emptyToNull(v.buyer_id),
      conclusion_from: this.emptyToNull(v.conclusion_from),
      conclusion_to: this.emptyToNull(v.conclusion_to),
      has_url: v.has_url.length ? v.has_url : null,
      has_tenders: v.has_tenders.length ? v.has_tenders : null,
      only_current: v.only_current.length ? v.only_current : null,
      supplier_id: v.supplier_id || null,
      'contract_type[]': v.contract_type.length ? v.contract_type : null,
      'procedure_type[]': v.procedure_type.length ? v.procedure_type : null,
      cpv: v.cpv || null,
      nuts: v.nuts || null,
      value_from: v.value_from,
      value_to: v.value_to,
      single_bid: v.single_bid,
      page: null,
    };
  }

  private emptyToNull<T extends string | Date | null>(value: T): T | null {
    return value === '' ? null : value;
  }

  public getSettledContractKpis(): Observable<SettledContractKpiResource> {
    return this.settledContractService.settledContractKpis().pipe(map(({ data }) => data));
  }

  public connectKpis(): typeof this.kpisState {
    return this.kpisState;
  }

  public getAllSettledContracts(
    params: SettledContractQueryParams,
  ): Observable<Paginated<SettledContract>> {
    return this.settledContractService.settledContractIndex(params).pipe(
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

  public toKpiCards(kpis?: SettledContractKpiResource): PageHeaderKpi[] {
    const nf = new Intl.NumberFormat('sk-SK');
    const pf = new Intl.NumberFormat('sk-SK', { maximumFractionDigits: 1 });
    const count = (value?: number): string =>
      value === undefined ? KPI_PLACEHOLDER : nf.format(value);
    const percent = (value?: number): string =>
      value === undefined ? KPI_PLACEHOLDER : `${pf.format(value)} %`;
    const change = Number(kpis?.contracts.change_pct);
    const changeLabel = Number.isFinite(change)
      ? ` (${change > 0 ? '+' : ''}${pf.format(change)} %)`
      : '';

    return [
      { label: 'Zmluvy', value: count(kpis?.contracts.total), icon: 'description' },
      {
        label: `Za posledných 30 dní${changeLabel}`,
        value: count(kpis?.contracts.last_30),
        icon: 'trending_up',
      },
      {
        label: 'S odkazom na zmluvu',
        value: percent(kpis?.coverage.with_url_pct),
        icon: 'link',
      },
      {
        label: 'Prepojené s ponukami',
        value: percent(kpis?.coverage.with_tenders_pct),
        icon: 'account_tree',
      },
      { label: 'Obstarávatelia', value: count(kpis?.reach.buyers), icon: 'account_balance' },
    ];
  }

  public getBuyers(search = '', selectedId: number | null = null): Observable<FilterOption[]> {
    return this.filterService
      .v1CodelistsBuyers({ search: search || undefined, selected_id: selectedId ?? undefined })
      .pipe(
        map(({ data }) => data.map(({ id, name }) => ({ value: id, label: name }))),
        catchError(() => of([])),
      );
  }

  public getContractTypes(): Observable<FilterOption[]> {
    return this.filterService
      .v1CodelistsContractNatures()
      .pipe(map(({ data }) => data.map(({ code, label_sk: label }) => ({ value: code, label }))));
  }

  public getProcedureTypes(): Observable<FilterOption[]> {
    return this.filterService
      .v1CodelistsProcedureTypes()
      .pipe(map(({ data }) => data.map(({ code, label_sk: label }) => ({ value: code, label }))));
  }

  private toFilterParams(v: SettledContractFilterValues): SettledContractFilterParams {
    const nuts = v.nuts.toUpperCase();
    const from = v.value_from !== null && v.value_from >= 0 ? v.value_from : undefined;
    const to = v.value_to !== null && v.value_to >= (from ?? 0) ? v.value_to : undefined;

    return {
      search: v.search || undefined,
      buyer_id: v.buyer_id ? Number(v.buyer_id) : undefined,
      conclusion_from: this.normalizeDate(v.conclusion_from) || undefined,
      conclusion_to: this.normalizeDate(v.conclusion_to) || undefined,
      has_url: this.toFlag(v.has_url),
      has_tenders: this.toFlag(v.has_tenders),
      only_current: v.only_current.length ? true : undefined,
      supplier_id: Number(v.supplier_id) || undefined,
      'contract_type[]': v.contract_type.length ? v.contract_type : undefined,
      'procedure_type[]': v.procedure_type.length ? v.procedure_type : undefined,
      cpv: /^\d{2,8}$/.test(v.cpv) ? v.cpv : undefined,
      nuts: /^[A-Z0-9]{1,5}$/.test(nuts) ? nuts : undefined,
      value_from: from,
      value_to: to,
      single_bid: v.single_bid ?? undefined,
    };
  }

  private toFlag(values: string[]): boolean | undefined {
    return values.length === 1 ? values[0] === '1' : undefined;
  }

  private normalizeFilterValues(
    value: Partial<SettledContractFilterValues>,
  ): SettledContractFilterValues {
    return {
      search: value.search ?? '',
      buyer_id: value.buyer_id ?? '',
      conclusion_from: this.normalizeDate(value.conclusion_from),
      conclusion_to: this.normalizeDate(value.conclusion_to),
      has_url: value.has_url ?? [],
      has_tenders: value.has_tenders ?? [],
      only_current: value.only_current ?? [],
      supplier_id: value.supplier_id ?? '',
      contract_type: value.contract_type ?? [],
      procedure_type: value.procedure_type ?? [],
      cpv: value.cpv?.trim() ?? '',
      nuts: value.nuts?.trim() ?? '',
      value_from: value.value_from ?? null,
      value_to: value.value_to ?? null,
      single_bid: value.single_bid ?? null,
    };
  }

  private normalizeDate(value: unknown): string {
    if (typeof value === 'string') {
      const parts = value.split('-');

      if (
        parts.length === 3 &&
        parts[0].length === 4 &&
        parts[1].length === 2 &&
        parts[2].length === 2 &&
        parts.every((part) => Number.isInteger(Number(part)))
      ) {
        return value;
      }

      const parsed = new Date(value);

      if (Number.isNaN(parsed.getTime())) {
        return '';
      }

      value = parsed;
    }

    if (value instanceof Date && !Number.isNaN(value.getTime())) {
      const year = value.getFullYear();
      const month = String(value.getMonth() + 1).padStart(2, '0');
      const day = String(value.getDate()).padStart(2, '0');

      return `${year.toString()}-${month}-${day}`;
    }

    return '';
  }
}

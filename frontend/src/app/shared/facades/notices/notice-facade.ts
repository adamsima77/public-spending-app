import {
  computed,
  effect,
  inject,
  Service,
  Signal,
  linkedSignal,
  Injector,
  signal,
} from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { takeUntilDestroyed, toSignal, rxResource, toObservable } from '@angular/core/rxjs-interop';
import { FormControl, FormGroup } from '@angular/forms';
import { debounceTime, distinctUntilChanged, filter, map, Observable } from 'rxjs';
import {
  NoticeKpiResource,
  NoticeService,
  FilterService,
  BuyerOptionResource,
  CpvCodeResource,
  NutCodeResource,
} from '@generated';
import { NoticeKpisModel } from '@shared/facades/notices/models/notice-kpis.model';
import {
  Notice,
  NoticeFilterForm,
  NoticeFilterParams,
  NoticeFilterValues,
  NoticeQueryParams,
  NoticeSort,
} from '@shared/models/notices.model';
import { PageHeaderKpi } from '@shared/ui/layout/page-header/models/page-header.model';
import { PageParams, Paginated } from '@shared/config/tables/models/paginated.model';
import { FilterOption } from '@shared/ui/filters/models/filter-option.model';
import { filtersEqual } from '@shared/utils/filters-equal.util';
import { Params } from '@angular/router';
import { KPI_PLACEHOLDER } from '@shared/ui/layout/page-header/models/page-header.model';
import { ParamMap } from '@angular/router';
import { FilterLookup } from '@shared/ui/filters/models/filter-lookup.model';

@Service()
export class NoticeFacade {
  private readonly noticeService = inject(NoticeService);
  private readonly filterService = inject(FilterService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private readonly injector = inject(Injector);

  private kpisState?: {
    kpis: Signal<NoticeKpiResource | undefined>;
    loading: Signal<boolean>;
    error: Signal<boolean>;
    reload: () => boolean;
  };

  private readFilters(params: ParamMap): NoticeFilterValues {
    return {
      search: params.get('search') ?? '',
      notice_type: this.queryValues('notice_type', params),
      form_type: this.queryValues('form_type', params),
      procedure_id: this.queryNumber('procedure_id', params),
      is_latest: this.queryBoolean('is_latest', params),
      published_from: params.get('published_from') ?? '',
      published_to: params.get('published_to') ?? '',
      cpv: params.get('cpv') ?? '',
      nuts: params.get('nuts') ?? '',
      contract_type: this.queryValues('contract_type', params),
      procedure_type: this.queryValues('procedure_type', params),
      value_from: this.queryNumber('value_from', params),
      value_to: this.queryNumber('value_to', params),
      buyer_id: params.get('buyer_id') ?? '',
      supplier_id: params.get('supplier_id') ?? '',
      eu_funded: this.queryBoolean('eu_funded', params),
      single_bid: this.queryBoolean('single_bid', params),
      has_contract: this.queryBoolean('has_contract', params),
    };
  }

  private createLookup(
    key: 'buyer_id' | 'supplier_id',
    load: (p: {
      search?: string;
      selected_id?: number;
    }) => Observable<{ data: BuyerOptionResource[] }>,
  ): FilterLookup {
    const query = signal('');
    const search = toSignal(toObservable(query).pipe(debounceTime(250)), { initialValue: '' });
    const id = toSignal(this.route.queryParamMap.pipe(map((p) => p.get(key) ?? '')), {
      requireSync: true,
    });

    const resource = rxResource({
      params: () => ({ search: search() || undefined, selected_id: Number(id()) || undefined }),
      stream: ({ params }) =>
        load(params).pipe(map(({ data }) => data.map((o) => ({ value: o.id, label: o.name })))),
    });

    const options = linkedSignal<FilterOption[] | undefined, FilterOption[]>({
      source: () => (resource.hasValue() ? resource.value() : undefined),
      computation: (value, previous) => value ?? previous?.value ?? [],
    });

    const selected = computed(() => options().find((o) => o.value === id()) ?? null, {
      equal: (a, b) => a?.value === b?.value,
    });

    return { options, selected, onQuery: (q) => query.set(q) };
  }

  public connectBuyers(): FilterLookup {
    return this.createLookup('buyer_id', (p) => this.filterService.v1CodelistsBuyers(p));
  }

  public connectSuppliers(): FilterLookup {
    return this.createLookup('supplier_id', (p) => this.filterService.v1CodelistsSuppliers(p));
  }

  public connectCpvCodes(): FilterLookup {
    return this.createCodeLookup('cpv', (p) => this.filterService.v1CodelistsCpvCodes(p));
  }

  public connectNutCodes(): FilterLookup {
    return this.createCodeLookup('nuts', (p) => this.filterService.v1CodelistsNutCodes(p));
  }

  private createCodeLookup(
    key: 'cpv' | 'nuts',
    load: (params: { search?: string; selected_code?: string }) => Observable<{
      data: (CpvCodeResource | NutCodeResource)[];
    }>,
  ): FilterLookup {
    const query = signal('');
    const search = toSignal(toObservable(query).pipe(debounceTime(250)), { initialValue: '' });
    const selectedCode = toSignal(this.route.queryParamMap.pipe(map((p) => p.get(key) ?? '')), {
      requireSync: true,
    });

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

  public getInitialFilterValues(): NoticeFilterForm {
    const v = this.readFilters(this.route.snapshot.queryParamMap);
    const text = (value: string): FormControl<string> =>
      new FormControl(value, { nonNullable: true });
    const list = (value: string[]): FormControl<string[]> =>
      new FormControl(value, { nonNullable: true });

    return new FormGroup({
      search: text(v.search),
      notice_type: list(v.notice_type),
      form_type: list(v.form_type),
      procedure_id: new FormControl(v.procedure_id),
      is_latest: new FormControl(v.is_latest),
      published_from: new FormControl<string | Date | null>(v.published_from, {
        nonNullable: true,
      }),
      published_to: new FormControl<string | Date | null>(v.published_to, { nonNullable: true }),
      cpv: text(v.cpv),
      nuts: text(v.nuts),
      contract_type: list(v.contract_type),
      procedure_type: list(v.procedure_type),
      value_from: new FormControl(v.value_from),
      value_to: new FormControl(v.value_to),
      buyer_id: text(v.buyer_id),
      supplier_id: text(v.supplier_id),
      eu_funded: new FormControl(v.eu_funded),
      single_bid: new FormControl(v.single_bid),
      has_contract: new FormControl(v.has_contract),
    });
  }

  private toQueryParams(v: NoticeFilterValues): Params {
    return {
      search: v.search || null,
      'notice_type[]': v.notice_type.length ? v.notice_type : null,
      'form_type[]': v.form_type.length ? v.form_type : null,
      procedure_id: v.procedure_id,
      is_latest: v.is_latest,
      published_from: this.emptyToNull(v.published_from),
      published_to: this.emptyToNull(v.published_to),
      cpv: v.cpv || null,
      nuts: v.nuts || null,
      'contract_type[]': v.contract_type.length ? v.contract_type : null,
      'procedure_type[]': v.procedure_type.length ? v.procedure_type : null,
      value_from: v.value_from,
      value_to: v.value_to,
      buyer_id: v.buyer_id || null,
      supplier_id: v.supplier_id || null,
      eu_funded: v.eu_funded,
      single_bid: v.single_bid,
      has_contract: v.has_contract,
      page: null,
    };
  }

  public connectNotices(
    pageState: Signal<PageParams<NoticeSort>>,
    filterForm: NoticeFilterForm,
  ): {
    notices: Signal<Paginated<Notice> | undefined>;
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
    const requestParams = computed<NoticeQueryParams>(() => ({
      ...pageState(),
      ...filterParams(),
    }));

    const noticesResource = rxResource({
      params: requestParams,
      stream: ({ params }) => this.getAllNotices(params),
    });

    const notices = linkedSignal<Paginated<Notice> | undefined, Paginated<Notice> | undefined>({
      source: () => (noticesResource.hasValue() ? noticesResource.value() : undefined),
      computation: (value, previous) => value ?? previous?.value,
    });

    return {
      notices,
      loading: noticesResource.isLoading,
      error: computed(() => noticesResource.error() !== undefined),
      reload: () => noticesResource.reload(),
      hasActiveFilters: computed(() => Object.values(filterParams()).some((v) => v !== undefined)),
    };
  }

  public getKpis(): Observable<NoticeKpiResource> {
    const response$: Observable<NoticeKpisModel> = this.noticeService.v1NoticeKpis();

    return response$.pipe(map(({ data }) => data));
  }

  public connectKpis(): NonNullable<typeof this.kpisState> {
    this.kpisState ??= this.createKpisState();

    return this.kpisState;
  }

  private createKpisState(): NonNullable<typeof this.kpisState> {
    const resource = rxResource({ stream: () => this.getKpis(), injector: this.injector });

    return {
      kpis: computed(() => (resource.hasValue() ? resource.value() : undefined)),
      loading: resource.isLoading,
      error: computed(() => resource.error() !== undefined),
      reload: () => resource.reload(),
    };
  }

  public getAllNotices(params: NoticeQueryParams): Observable<Paginated<Notice>> {
    return this.noticeService.v1NoticesIndex(params).pipe(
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

  public toKpiCards(kpis?: NoticeKpiResource): PageHeaderKpi[] {
    const nf = new Intl.NumberFormat('sk-SK');
    const pf = new Intl.NumberFormat('sk-SK', { maximumFractionDigits: 1 });
    const count = (value?: number): string =>
      value === undefined ? KPI_PLACEHOLDER : nf.format(value);
    const decimal = (value?: number): string =>
      value === undefined ? KPI_PLACEHOLDER : pf.format(value);
    const percent = (value?: number | null): string =>
      value === undefined || value === null ? KPI_PLACEHOLDER : `${pf.format(value)} %`;

    return [
      { label: 'Oznámenia celkom', value: count(kpis?.notices.total), icon: 'description' },
      { label: 'Časti zákaziek', value: count(kpis?.lots.total), icon: 'layers' },
      {
        label: 'Úspešnosť pridelenia',
        value: percent(kpis?.award_rate.percent),
        icon: 'check_circle',
      },
      {
        label: 'Priemer ponúk na časť',
        value: decimal(kpis?.competition.avg_bids_per_lot),
        icon: 'groups',
      },
      {
        label: 'Financované z EÚ',
        value: percent(kpis?.eu_funding.percent),
        icon: 'euro',
      },
    ];
  }

  private toFilterParams(v: NoticeFilterValues): NoticeFilterParams {
    const nuts = v.nuts.toUpperCase();
    const from = v.value_from !== null && v.value_from >= 0 ? v.value_from : undefined;
    const to = v.value_to !== null && v.value_to >= (from ?? 0) ? v.value_to : undefined;

    return {
      search: v.search || undefined,
      'notice_type[]': v.notice_type.length ? v.notice_type : undefined,
      'form_type[]': v.form_type.length ? v.form_type : undefined,
      procedure_id: v.procedure_id ?? undefined,
      is_latest: v.is_latest ?? undefined,
      published_from: this.normalizeDate(v.published_from) || undefined,
      published_to: this.normalizeDate(v.published_to) || undefined,
      cpv: /^\d{2,8}$/.test(v.cpv) ? v.cpv : undefined,
      nuts: /^[A-Z0-9]{1,5}$/.test(nuts) ? nuts : undefined,
      'contract_type[]': v.contract_type.length ? v.contract_type : undefined,
      'procedure_type[]': v.procedure_type.length ? v.procedure_type : undefined,
      value_from: from,
      value_to: to,
      buyer_id: Number(v.buyer_id) || undefined,
      supplier_id: Number(v.supplier_id) || undefined,
      eu_funded: v.eu_funded ?? undefined,
      single_bid: v.single_bid ?? undefined,
      has_contract: v.has_contract ?? undefined,
    };
  }

  private normalizeFilterValues(value: Partial<NoticeFilterValues>): NoticeFilterValues {
    return {
      search: value.search ?? '',
      notice_type: value.notice_type ?? [],
      form_type: value.form_type ?? [],
      procedure_id: value.procedure_id ?? null,
      is_latest: value.is_latest ?? null,
      published_from: this.normalizeDate(value.published_from),
      published_to: this.normalizeDate(value.published_to),
      cpv: value.cpv?.trim() ?? '',
      nuts: value.nuts?.trim() ?? '',
      contract_type: value.contract_type ?? [],
      procedure_type: value.procedure_type ?? [],
      value_from: value.value_from ?? null,
      value_to: value.value_to ?? null,
      buyer_id: value.buyer_id ?? '',
      supplier_id: value.supplier_id ?? '',
      eu_funded: value.eu_funded ?? null,
      single_bid: value.single_bid ?? null,
      has_contract: value.has_contract ?? null,
    };
  }

  private normalizeDate(value: unknown): string {
    if (typeof value === 'string') {
      const dateParts = value.split('-');

      if (
        dateParts.length === 3 &&
        dateParts[0].length === 4 &&
        dateParts[1].length === 2 &&
        dateParts[2].length === 2 &&
        dateParts.every((part) => Number.isInteger(Number(part)))
      ) {
        return value;
      }

      const parsed = new Date(value);

      if (!Number.isNaN(parsed.getTime())) {
        value = parsed;
      } else {
        return '';
      }
    }

    if (value instanceof Date && !Number.isNaN(value.getTime())) {
      const year = value.getFullYear();
      const month = String(value.getMonth() + 1).padStart(2, '0');
      const day = String(value.getDate()).padStart(2, '0');

      return `${year.toString()}-${month}-${day}`;
    }

    return '';
  }

  private emptyToNull<T extends string | Date | null>(value: T): T | null {
    return value === '' ? null : value;
  }

  private queryValues(
    key: 'notice_type' | 'form_type' | 'contract_type' | 'procedure_type',
    params: ParamMap,
  ): string[] {
    return params.getAll(key).length ? params.getAll(key) : params.getAll(`${key}[]`);
  }

  private queryNumber(
    key: 'procedure_id' | 'value_from' | 'value_to' | 'buyer_id' | 'supplier_id',
    params: ParamMap,
  ): number | null {
    const raw = params.get(key);
    const parsed = Number(raw);

    return raw && Number.isFinite(parsed) ? parsed : null;
  }

  private queryBoolean(
    key: 'is_latest' | 'eu_funded' | 'single_bid' | 'has_contract',
    params: ParamMap,
  ): boolean | null {
    const raw = params.get(key);

    if (raw === 'true' || raw === '1') {
      return true;
    }

    if (raw === 'false' || raw === '0') {
      return false;
    }

    return null;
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

  public getNoticeTypes(): Observable<FilterOption[]> {
    return this.filterService.v1CodelistsNoticeTypes().pipe(
      map(({ data }) =>
        data.map(({ code, label_sk: label }) => ({
          value: code,
          label,
        })),
      ),
    );
  }

  public getFormTypes(): Observable<FilterOption[]> {
    return this.filterService.v1CodelistsFormTypes().pipe(
      map(({ data }) =>
        data.map(({ code, label_sk: label }) => ({
          value: code,
          label,
        })),
      ),
    );
  }
}

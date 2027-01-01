import {
  ChangeDetectionStrategy,
  Component,
  computed,
  inject,
  input,
  numberAttribute,
} from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { PageEvent } from '@angular/material/paginator';
import { Sort } from '@angular/material/sort';
import { Router } from '@angular/router';
import { PageHeaderData } from '@shared/ui/layout/page-header/models/page-header.model';
import { SettledContractFacade } from '@shared/facades/settled-contracts/list/settled-contract-facade';
import { SETTLED_CONTRACTS_PAGE_CONFIG } from '@shared/config/page-headers/settled-contract-header.config';
import { DataTable } from '@shared/ui/data-display/data-table/data-table';
import { settledContractColumns } from '@shared/config/tables/settled-contract-table.config';
import { PageParams, PageSize, toPageSize } from '@shared/config/tables/models/paginated.model';
import { paginatedSizes } from '@shared/config/tables/paginated-sizes.config';
import { SettledContract, SettledContractSort } from '@shared/models/settled-contracts.model';
import { SettledContractFilters } from '@components/ui/settled-contract-filters/settled-contract-filters';
import { PageCardShell } from '@shared/ui/wrappers/page-card-shell/page-card-shell';
import { contractDetailLink } from '@shared/utils/detail-links';

@Component({
  imports: [PageCardShell, DataTable, SettledContractFilters],
  selector: 'app-settled-contracts',
  styleUrl: './settled-contracts.scss',
  templateUrl: './settled-contracts.html',
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class SettledContracts {
  private readonly facade = inject(SettledContractFacade);
  private readonly router = inject(Router);

  readonly page = input(1, { transform: (v: unknown): number => numberAttribute(v, 1) });
  readonly per_page = input<PageSize, unknown>(25, { transform: toPageSize });
  readonly sort = input<SettledContractSort>();
  readonly direction = input<'asc' | 'desc' | null>(null);

  private readonly pageState = computed<PageParams<SettledContractSort>>(() => ({
    page: this.page(),
    per_page: this.per_page(),
    sort: this.sort(),
    direction: this.direction(),
  }));

  protected readonly columns = settledContractColumns;
  protected readonly rows = computed(() => this.settledContracts()?.data ?? []);
  protected readonly meta = computed(() => this.settledContracts()?.meta);
  protected readonly pageSizeOptions = paginatedSizes;
  protected readonly rowLink = contractDetailLink;
  protected readonly rowKey = (c: SettledContract): number => c.id;
  protected readonly filterForm = this.facade.getInitialFilterValues();

  protected readonly contractTypes = toSignal(this.facade.getContractTypes(), {
    initialValue: [],
  });

  protected readonly procedureTypes = toSignal(this.facade.getProcedureTypes(), {
    initialValue: [],
  });

  private readonly state = this.facade.connectSettledContracts(this.pageState, this.filterForm);

  protected readonly settledContracts = this.state.settledContracts;
  protected readonly loading = this.state.loading;
  protected readonly error = this.state.error;
  protected readonly reloadSettledContracts = this.state.reload;
  protected readonly hasActiveFilters = this.state.hasActiveFilters;
  protected readonly buyers = this.state.buyers;
  protected readonly suppliers = this.state.suppliers;
  protected readonly cpv = this.state.cpv;
  protected readonly nuts = this.state.nuts;

  private readonly kpis = this.facade.connectKpis();

  protected readonly pageHeaderData = computed<PageHeaderData>(() => {
    return {
      ...SETTLED_CONTRACTS_PAGE_CONFIG,
      kpis: this.facade.toKpiCards(this.kpis.kpis()),
      loading: this.kpis.loading(),
      error: this.kpis.error(),
      reloadKpis: this.kpis.reload,
    };
  });

  protected readonly sortState = computed<Sort | undefined>(() => {
    const active = this.sort();

    return active ? { active, direction: this.direction() ?? 'asc' } : undefined;
  });

  protected onPageChange(event: PageEvent): void {
    void this.router.navigate([], {
      queryParams: { page: event.pageIndex + 1, per_page: event.pageSize },
      queryParamsHandling: 'merge',
    });
  }

  protected onSortChange(sort: Sort): void {
    void this.router.navigate([], {
      queryParams: {
        sort: sort.direction ? sort.active : null,
        direction: sort.direction || null,
        page: null,
      },
      queryParamsHandling: 'merge',
    });
  }
}

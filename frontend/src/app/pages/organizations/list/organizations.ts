import {
  ChangeDetectionStrategy,
  Component,
  computed,
  inject,
  input,
  numberAttribute,
} from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { Router } from '@angular/router';
import { PageEvent } from '@angular/material/paginator';
import { PageHeaderData } from '@shared/ui/layout/page-header/models/page-header.model';
import { OrganizationFacade } from '@shared/facades/organizations/list-facade/organization-facade';
import { ORGANIZATIONS_PAGE_CONFIG } from '@shared/config/page-headers/organization-header.config';
import { DataTable } from '@shared/ui/data-display/data-table/data-table';
import { organizationColumns } from '@shared/config/tables/organization-table.config';
import { PageParams, PageSize, toPageSize } from '@shared/config/tables/models/paginated.model';
import { paginatedSizes } from '@shared/config/tables/paginated-sizes.config';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { Sort } from '@angular/material/sort';
import { Organization, OrganizationSort } from '@shared/models/organizations.model';
import { MatCardModule } from '@angular/material/card';
import { roleOptions } from '@shared/config/filters/organization-role.config';
import { OrganizationFilters } from '@components/ui/organization-filters/organization-filters';
import { PageCardShell } from '@shared/ui/wrappers/page-card-shell/page-card-shell';
import { organizationDetailLink } from '@shared/utils/detail-links';
import { ExportDialogService } from '@shared/services/exports/export-dialog-service/export-dialog-service';

@Component({
  imports: [
    PageCardShell,
    DataTable,
    MatButtonModule,
    MatIconModule,
    MatCardModule,
    OrganizationFilters,
  ],
  selector: 'app-organizations',
  styleUrl: './organizations.scss',
  templateUrl: './organizations.html',
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class Organizations {
  private readonly organizationFacade = inject(OrganizationFacade);
  private readonly router = inject(Router);
  private readonly exportDialogService = inject(ExportDialogService);

  readonly page = input(1, { transform: (v: unknown): number => numberAttribute(v, 1) });
  readonly per_page = input<PageSize, unknown>(25, { transform: toPageSize });
  readonly sort = input<OrganizationSort>();
  readonly direction = input<'asc' | 'desc' | null>(null);

  private readonly pageState = computed<PageParams<OrganizationSort>>(() => ({
    page: this.page(),
    per_page: this.per_page(),
    sort: this.sort(),
    direction: this.direction(),
  }));

  protected readonly rowKey = (org: Organization): number => org.id;
  protected readonly columns = organizationColumns;
  protected readonly rows = computed(() => this.organizations()?.data ?? []);
  protected readonly meta = computed(() => this.organizations()?.meta);
  protected readonly pageSizeOptions = paginatedSizes;
  protected readonly rowLink = organizationDetailLink;
  protected readonly roleFilterOptions = roleOptions;

  protected readonly companySizeFilters = toSignal(this.organizationFacade.getCompanySizes(), {
    initialValue: [],
  });

  protected readonly countryFilters = toSignal(this.organizationFacade.getOrganizationCountries(), {
    initialValue: [],
  });

  protected readonly contractTypeFilters = toSignal(this.organizationFacade.getContractTypes(), {
    initialValue: [],
  });

  protected readonly buyers = this.organizationFacade.connectBuyers();
  protected readonly suppliers = this.organizationFacade.connectSuppliers();
  protected readonly cpvCodes = this.organizationFacade.connectCpvCodes();
  protected readonly nutCodes = this.organizationFacade.connectNutCodes();

  protected readonly filterForm = this.organizationFacade.getInitialFilterValues();

  private readonly organizationState = this.organizationFacade.connectOrganizations(
    this.pageState,
    this.filterForm,
  );

  protected readonly loading = this.organizationState.loading;
  protected readonly error = this.organizationState.error;
  protected readonly reloadOrganizations = this.organizationState.reload;

  protected readonly organizations = this.organizationState.organizations;
  protected readonly hasActiveFilters = this.organizationState.hasActiveFilters;

  private readonly kpis = this.organizationFacade.connectKpis();

  protected readonly pageHeaderData = computed<PageHeaderData>(() => {
    return {
      ...ORGANIZATIONS_PAGE_CONFIG,
      kpis: this.organizationFacade.toKpiCards(this.kpis.kpis()),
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

  protected openExportDialog(): void {
    //this.exportDialogService.openExportDialog();
  }
}

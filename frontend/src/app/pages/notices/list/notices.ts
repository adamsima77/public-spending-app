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
import { Sort } from '@angular/material/sort';
import { DataTable } from '@shared/ui/data-display/data-table/data-table';
import { PageHeaderData } from '@shared/ui/layout/page-header/models/page-header.model';
import { NoticeFacade } from '@shared/facades/notices/notice-facade';
import { NOTICE_PAGE_CONFIG } from '@shared/config/page-headers/notice-header.config';
import { NoticeFilters } from '@components/ui/notice-filters/notice-filters';
import { NOTICE_COLUMNS } from '@shared/config/tables/notice-table.config';
import { PageParams, PageSize, toPageSize } from '@shared/config/tables/models/paginated.model';
import { paginatedSizes } from '@shared/config/tables/paginated-sizes.config';
import { Notice, NoticeSort } from '@shared/models/notices.model';
import { PageCardShell } from '@shared/ui/wrappers/page-card-shell/page-card-shell';
import { noticeDetailLink } from '@shared/utils/detail-links';

@Component({
  imports: [PageCardShell, DataTable, NoticeFilters],
  selector: 'app-notices',
  styleUrl: './notices.scss',
  templateUrl: './notices.html',
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class Notices {
  private readonly noticeFacade = inject(NoticeFacade);
  private readonly router = inject(Router);

  readonly page = input(1, { transform: (v: unknown): number => numberAttribute(v, 1) });
  readonly per_page = input<PageSize, unknown>(25, { transform: toPageSize });
  readonly sort = input<NoticeSort>();
  readonly direction = input<'asc' | 'desc' | null>(null);
  protected readonly buyers = this.noticeFacade.connectBuyers();
  protected readonly suppliers = this.noticeFacade.connectSuppliers();
  protected readonly cpv = this.noticeFacade.connectCpvCodes();
  protected readonly nuts = this.noticeFacade.connectNutCodes();

  private readonly pageState = computed<PageParams<NoticeSort>>(() => ({
    page: this.page(),
    per_page: this.per_page(),
    sort: this.sort(),
    direction: this.direction(),
  }));

  protected readonly contractTypeFilters = toSignal(this.noticeFacade.getContractTypes(), {
    initialValue: [],
  });

  protected readonly procedureTypeFilters = toSignal(this.noticeFacade.getProcedureTypes(), {
    initialValue: [],
  });

  protected readonly columns = NOTICE_COLUMNS;
  protected readonly rows = computed(() => this.notices()?.data ?? []);
  protected readonly meta = computed(() => this.notices()?.meta);
  protected readonly pageSizeOptions = paginatedSizes;
  protected readonly rowLink = noticeDetailLink;
  protected readonly rowKey = (notice: Notice): number => notice.id;
  protected readonly noticeTypeFilters = toSignal(this.noticeFacade.getNoticeTypes(), {
    initialValue: [],
  });

  protected readonly formTypeFilters = toSignal(this.noticeFacade.getFormTypes(), {
    initialValue: [],
  });

  protected readonly filterForm = this.noticeFacade.getInitialFilterValues();

  private readonly noticeState = this.noticeFacade.connectNotices(this.pageState, this.filterForm);

  protected readonly notices = this.noticeState.notices;
  protected readonly loading = this.noticeState.loading;
  protected readonly error = this.noticeState.error;
  protected readonly reloadNotices = this.noticeState.reload;
  protected readonly hasActiveFilters = this.noticeState.hasActiveFilters;

  private readonly kpis = this.noticeFacade.connectKpis();

  protected readonly pageHeaderData = computed<PageHeaderData>(() => {
    return {
      ...NOTICE_PAGE_CONFIG,
      kpis: this.noticeFacade.toKpiCards(this.kpis.kpis()),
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

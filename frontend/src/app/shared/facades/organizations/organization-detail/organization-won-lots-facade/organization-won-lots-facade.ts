import { inject, linkedSignal, Service, signal } from '@angular/core';
import { rxResource } from '@angular/core/rxjs-interop';
import { PageEvent } from '@angular/material/paginator';
import {
  LotResultResource,
  LotTenderResource,
  NoticeLotResource,
  NoticeResource,
  OrganizationDetailService,
} from '@generated';
import { OrganizationDetailStore } from '@shared/facades/organizations/organization-detail/organization-detail-store';
import { PageSize, toPageSize } from '@shared/config/tables/models/paginated.model';

export interface NoticeGroup {
  isCurrent: boolean;
  notice: NoticeResource | null;
  recordId: number;
  results: LotResultResource[];
  tenders: LotTenderResource[];
}

export interface NoticeView {
  currentNotice: NoticeResource | null;
  currentResults: LotResultResource[];
  currentTenders: LotTenderResource[];
  historyResults: LotResultResource[];
  historyTenders: LotTenderResource[];
}

@Service()
export class OrganizationWonLotsFacade {
  private readonly api = inject(OrganizationDetailService);
  private readonly store = inject(OrganizationDetailStore);

  readonly perPageWonLots = signal<PageSize>(25);
  readonly pageWonLots = linkedSignal({
    source: () => ({ id: this.store.organizationId(), perPage: this.perPageWonLots() }),
    computation: () => 1,
  });

  private readonly wonLotsResource = rxResource({
    params: () => {
      const organization = this.store.organizationId();

      return organization
        ? { organization, page: this.pageWonLots(), per_page: this.perPageWonLots() }
        : undefined;
    },
    stream: ({ params }) =>
      this.store.get(
        params.organization,
        `won-lots:${params.page.toString()}:${params.per_page.toString()}`,
        () => this.api.organizationDetailWonLots(params),
      ),
  });

  readonly wonLots = this.wonLotsResource.value;
  readonly isLoadingWonLots = this.wonLotsResource.isLoading;
  readonly errorWonLots = this.wonLotsResource.error;
  readonly reloadWonLots = (): boolean => this.wonLotsResource.reload();

  onPageChange(event: PageEvent): void {
    if (event.pageSize !== this.perPageWonLots()) {
      this.perPageWonLots.set(toPageSize(event.pageSize, this.perPageWonLots()));

      return;
    }
    this.pageWonLots.set(event.pageIndex + 1);
  }

  noticeView(lot: NoticeLotResource): NoticeView {
    const winningId =
      lot.winning_notice_record_id === undefined ? null : Number(lot.winning_notice_record_id);
    const isCurrent = (item: { notice_record_id: number }): boolean =>
      item.notice_record_id === winningId;

    const tenders = lot.tenders ?? [];
    const results = lot.lot_results ?? [];
    const currentTenders = tenders.filter((t) => isCurrent(t));
    const currentResults = results.filter((r) => isCurrent(r));

    return {
      currentNotice: currentResults[0]?.notice ?? currentTenders[0]?.notice ?? null,
      currentResults,
      currentTenders,
      historyResults: results.filter((r) => !isCurrent(r)),
      historyTenders: tenders.filter((t) => !isCurrent(t)),
    };
  }

  readonly priceDelta = (lot: {
    winning_amount?: string;
    winning_currency?: string;
    estimated_value: string | null;
    estimated_currency: string | null;
  }): number | null => {
    const winning = Number(lot.winning_amount);
    const estimated = Number(lot.estimated_value);

    if (!lot.winning_amount || !estimated) {
      return null;
    }

    if ((lot.winning_currency ?? 'EUR') !== (lot.estimated_currency ?? 'EUR')) {
      return null;
    }

    return (winning - estimated) / estimated;
  };
}

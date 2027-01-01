import { DatePipe, DecimalPipe, ViewportScroller } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatButtonToggleModule } from '@angular/material/button-toggle';
import { MatIconModule } from '@angular/material/icon';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { OrganizationContractsFacade } from '@shared/facades/organizations/organization-detail/organization-contracts-facade/organization-contracts-facade';
import { EllipsisDirective } from '@shared/directives/ellipsis.directive';
import { Accordion } from '@shared/ui/accordion/accordion-wrapper/accordion';
import { AccordionPanel } from '@shared/ui/accordion/accordion-panel/accordion-panel';
import { DetailSection } from '@shared/ui/description-list/detail-section/detail-section';
import { InfoList } from '@shared/ui/description-list/info-list/info-list';
import { InfoRow } from '@shared/ui/description-list/info-row/info-row';
import { SubItem } from '@shared/ui/description-list/sub-item/sub-item';
import { SubList } from '@shared/ui/description-list/sub-list/sub-list';
import { StatusLabel } from '@shared/ui/data-display/status-label/status-label';
import { MetaItem } from '@shared/ui/data-display/meta-item/meta-item';
import { ProgressBar } from '@shared/ui/loaders/progress-bar/progress-bar';
import { SpinnerLoader } from '@shared/ui/loaders/spinner-loader/spinner-loader';
import { RouterLink } from '@angular/router';
import { toPageSize } from '@shared/config/tables/models/paginated.model';
import {
  contractDetailLink,
  lotDetailLink,
  noticeDetailLink,
  organizationDetailLink,
} from '@shared/utils/detail-links';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [
    Accordion,
    AccordionPanel,
    DatePipe,
    DecimalPipe,
    DetailSection,
    InfoList,
    InfoRow,
    MatButtonModule,
    MatButtonToggleModule,
    MatIconModule,
    MatPaginatorModule,
    MetaItem,
    ProgressBar,
    SpinnerLoader,
    StatusLabel,
    EllipsisDirective,
    SubItem,
    SubList,
    RouterLink,
  ],
  selector: 'app-organization-contracts',
  styleUrl: './organization-contracts.scss',
  templateUrl: './organization-contract.html',
})
export class OrganizationContracts {
  protected readonly facade = inject(OrganizationContractsFacade);
  protected readonly contractLink = contractDetailLink;
  protected readonly lotLink = lotDetailLink;
  protected readonly noticeLink = noticeDetailLink;
  protected readonly organizationLink = organizationDetailLink;
  private readonly viewportScroller = inject(ViewportScroller);

  onPaginatorPageChange(event: PageEvent): void {
    if (event.pageSize !== this.facade.perPageContracts()) {
      this.facade.perPageContracts.set(toPageSize(event.pageSize, this.facade.perPageContracts()));
    } else {
      this.facade.pageContracts.set(event.pageIndex + 1);
    }

    this.viewportScroller.scrollToPosition([0, 0], { behavior: 'smooth' });
  }
}

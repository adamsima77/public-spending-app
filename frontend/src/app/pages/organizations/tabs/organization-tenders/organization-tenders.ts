import { CurrencyPipe, DecimalPipe, ViewportScroller } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { OrganizationTendersFacade } from '@shared/facades/organizations/organization-detail/organization-tenders-facade/organization-tenders-facade';
import { EllipsisDirective } from '@shared/directives/ellipsis.directive';
import { Accordion } from '@shared/ui/accordion/accordion-wrapper/accordion';
import { AccordionPanel } from '@shared/ui/accordion/accordion-panel/accordion-panel';
import { DetailSection } from '@shared/ui/description-list/detail-section/detail-section';
import { InfoList } from '@shared/ui/description-list/info-list/info-list';
import { InfoRow } from '@shared/ui/description-list/info-row/info-row';
import { StatusLabel } from '@shared/ui/data-display/status-label/status-label';
import { ProgressBar } from '@shared/ui/loaders/progress-bar/progress-bar';
import { SpinnerLoader } from '@shared/ui/loaders/spinner-loader/spinner-loader';
import { MetaItem } from '@shared/ui/data-display/meta-item/meta-item';
import { RouterLink } from '@angular/router';
import { OrganizationRelatedLinks } from '../organization-related-links/organization-related-links';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [
    Accordion,
    AccordionPanel,
    CurrencyPipe,
    DecimalPipe,
    DetailSection,
    InfoList,
    InfoRow,
    MatButtonModule,
    MatIconModule,
    MatPaginatorModule,
    MetaItem,
    ProgressBar,
    SpinnerLoader,
    StatusLabel,
    EllipsisDirective,
    RouterLink,
    OrganizationRelatedLinks,
  ],
  selector: 'app-organization-tenders',
  styleUrl: './organization-tenders.scss',
  templateUrl: './organization-tenders.html',
})
export class OrganizationTenders {
  protected readonly facade = inject(OrganizationTendersFacade);
  private readonly viewportScroller = inject(ViewportScroller);

  onPaginatorPageChange(event: PageEvent): void {
    if (event.pageSize !== this.facade.perPageTenders()) {
      this.facade.perPageTenders.set(event.pageSize);
    } else {
      this.facade.pageTenders.set(event.pageIndex + 1);
    }

    this.viewportScroller.scrollToPosition([0, 0], { behavior: 'smooth' });
  }
}

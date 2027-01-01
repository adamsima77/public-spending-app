import {
  CurrencyPipe,
  DatePipe,
  DecimalPipe,
  NgTemplateOutlet,
  ViewportScroller,
} from '@angular/common';
import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { OrganizationWonLotsFacade } from '@shared/facades/organizations/organization-detail/organization-won-lots-facade/organization-won-lots-facade';
import { EllipsisDirective } from '@shared/directives/ellipsis.directive';
import { Accordion } from '@shared/ui/accordion/accordion-wrapper/accordion';
import { AccordionPanel } from '@shared/ui/accordion/accordion-panel/accordion-panel';
import { StatusLabel } from '@shared/ui/data-display/status-label/status-label';
import { MetaItem } from '@shared/ui/data-display/meta-item/meta-item';
import { DetailSection } from '@shared/ui/description-list/detail-section/detail-section';
import { InfoList } from '@shared/ui/description-list/info-list/info-list';
import { InfoRow } from '@shared/ui/description-list/info-row/info-row';
import { SubItem } from '@shared/ui/description-list/sub-item/sub-item';
import { SubList } from '@shared/ui/description-list/sub-list/sub-list';
import { ProgressBar } from '@shared/ui/loaders/progress-bar/progress-bar';
import { SpinnerLoader } from '@shared/ui/loaders/spinner-loader/spinner-loader';
import { PercentPipe } from '@angular/common';
import { RouterLink } from '@angular/router';
import { lotDetailLink, noticeDetailLink, tenderDetailLink } from '@shared/utils/detail-links';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [
    Accordion,
    AccordionPanel,
    CurrencyPipe,
    DatePipe,
    DecimalPipe,
    DetailSection,
    InfoList,
    InfoRow,
    MatButtonModule,
    MatIconModule,
    MatPaginatorModule,
    MetaItem,
    NgTemplateOutlet,
    ProgressBar,
    SpinnerLoader,
    StatusLabel,
    EllipsisDirective,
    SubItem,
    SubList,
    PercentPipe,
    RouterLink,
  ],
  selector: 'app-organization-won-lots',
  styleUrl: './organization-won-lots.scss',
  templateUrl: './organization-won-lots.html',
})
export class OrganizationWonLots {
  protected readonly facade = inject(OrganizationWonLotsFacade);
  protected readonly lotLink = lotDetailLink;
  protected readonly noticeLink = noticeDetailLink;
  protected readonly tenderLink = tenderDetailLink;
  private readonly viewportScroller = inject(ViewportScroller);

  onPaginatorPageChange(event: PageEvent): void {
    this.facade.onPageChange(event);
    this.viewportScroller.scrollToPosition([0, 0], { behavior: 'smooth' });
  }
}

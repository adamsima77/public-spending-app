import { CurrencyPipe, DatePipe, DecimalPipe, ViewportScroller } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { OrganizationProceduresFacade } from '@shared/facades/organizations/organization-detail/organization-procedure-facade/organization-procedures-facade';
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
import { SubItem } from '@shared/ui/description-list/sub-item/sub-item';
import { SubList } from '@shared/ui/description-list/sub-list/sub-list';
import { RouterLink } from '@angular/router';
import { lotDetailLink, noticeDetailLink } from '@shared/utils/detail-links';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [
    Accordion,
    AccordionPanel,
    StatusLabel,
    EllipsisDirective,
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
    ProgressBar,
    SpinnerLoader,
    SubItem,
    SubList,
    RouterLink,
  ],
  selector: 'app-organization-procedures',
  styleUrl: './organization-procedures.scss',
  templateUrl: './organization-procedures.html',
})
export class OrganizationProcedures {
  protected readonly facade = inject(OrganizationProceduresFacade);
  protected readonly lotLink = lotDetailLink;
  protected readonly noticeLink = noticeDetailLink;
  private readonly viewportScroller = inject(ViewportScroller);

  onPaginatorPageChange(event: PageEvent): void {
    this.facade.onPageChange(event);
    this.viewportScroller.scrollToPosition([0, 0], { behavior: 'smooth' });
  }
}

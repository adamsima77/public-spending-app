import { CurrencyPipe, DatePipe, DecimalPipe, PercentPipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { RouterLink } from '@angular/router';
import { OrganizationSummaryFacade } from '@shared/facades/organizations/organization-detail/organization-summary-facade/organization-summary-facade';
import { Accordion } from '@shared/ui/accordion/accordion-wrapper/accordion';
import { AccordionPanel } from '@shared/ui/accordion/accordion-panel/accordion-panel';
import { InfoList } from '@shared/ui/description-list/info-list/info-list';
import { InfoRow } from '@shared/ui/description-list/info-row/info-row';
import { SpinnerLoader } from '@shared/ui/loaders/spinner-loader/spinner-loader';
import { OrganizationRelatedLinks } from '../organization-related-links/organization-related-links';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [
    Accordion,
    AccordionPanel,
    CurrencyPipe,
    DatePipe,
    DecimalPipe,
    InfoList,
    InfoRow,
    MatButtonModule,
    MatIconModule,
    PercentPipe,
    RouterLink,
    OrganizationRelatedLinks,
    SpinnerLoader,
  ],
  selector: 'app-organization-summary',
  styleUrl: './organization-summary.scss',
  templateUrl: './organization-summary.html',
})
export class OrganizationSummary {
  protected readonly facade = inject(OrganizationSummaryFacade);

  protected ratio(part: number, total: number): number | null {
    return total > 0 ? part / total : null;
  }
}

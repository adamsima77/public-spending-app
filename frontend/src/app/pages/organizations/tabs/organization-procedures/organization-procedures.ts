import { CurrencyPipe, DatePipe, DecimalPipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatPaginatorModule } from '@angular/material/paginator';
import { OrganizationProceduresFacade } from '@shared/facades/organizations/organization-detail/organization-procedure-facade/organization-procedures-facade';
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

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [
    Accordion,
    AccordionPanel,
    StatusLabel,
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
  ],
  selector: 'app-organization-procedures',
  styleUrl: './organization-procedures.scss',
  templateUrl: './organization-procedures.html',
})
export class OrganizationProcedures {
  protected readonly facade = inject(OrganizationProceduresFacade);
}

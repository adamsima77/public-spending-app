import { CurrencyPipe, DatePipe, DecimalPipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, effect, inject, input } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { RouterLink } from '@angular/router';
import { NoticeDetailFacade } from '@shared/facades/notices/detail/notice-detail';
import { Accordion } from '@shared/ui/accordion/accordion-wrapper/accordion';
import { AccordionPanel } from '@shared/ui/accordion/accordion-panel/accordion-panel';
import { InfoList } from '@shared/ui/description-list/info-list/info-list';
import { InfoRow } from '@shared/ui/description-list/info-row/info-row';
import { SpinnerLoader } from '@shared/ui/loaders/spinner-loader/spinner-loader';
import { ContentCardShell } from '@shared/ui/wrappers/content-card-shell/content-card-shell';
import { DetailSection } from '@shared/ui/description-list/detail-section/detail-section';
import { MetaItem } from '@shared/ui/data-display/meta-item/meta-item';
import { StatusLabel } from '@shared/ui/data-display/status-label/status-label';
import { SubItem } from '@shared/ui/description-list/sub-item/sub-item';
import { SubList } from '@shared/ui/description-list/sub-list/sub-list';
import { EllipsisDirective } from '@shared/directives/ellipsis.directive';
import {
  contractDetailLink,
  lotDetailLink,
  noticeDetailLink,
  organizationDetailLink,
  tenderDetailLink,
} from '@shared/utils/detail-links';
import { NoticeExportService } from '@generated/services/notice-export.service';
import { ExportDialogService } from '@shared/services/exports/export-dialog-service/export-dialog-service';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [
    Accordion,
    AccordionPanel,
    ContentCardShell,
    CurrencyPipe,
    DatePipe,
    DecimalPipe,
    DetailSection,
    InfoList,
    InfoRow,
    MatButtonModule,
    MatIconModule,
    MetaItem,
    RouterLink,
    SpinnerLoader,
    StatusLabel,
    SubItem,
    SubList,
    EllipsisDirective,
  ],
  selector: 'app-notice-detail',
  styleUrl: './notice-detail.scss',
  templateUrl: './notice-detail.html',
})
export class NoticeDetail {
  protected readonly exportDialog = inject(ExportDialogService);
  private readonly noticeExports = inject(NoticeExportService);
  protected readonly facade = inject(NoticeDetailFacade);
  protected readonly contractLink = contractDetailLink;
  protected readonly lotLink = lotDetailLink;
  protected readonly noticeLink = noticeDetailLink;
  protected readonly organizationLink = organizationDetailLink;
  protected readonly tenderLink = tenderDetailLink;
  readonly id = input.required<string>();

  private readonly watchId = effect(() => {
    this.facade.noticeId.set(this.id());
  });

  protected exportNotice(id: number): void {
    this.exportDialog.open({
      title: 'Exportovať oznámenie',
      description: 'Vyberte formát súboru.',
      create: (format) => this.noticeExports.noticeExportStore({ notice: id, body: { format } }),
    });
  }
}

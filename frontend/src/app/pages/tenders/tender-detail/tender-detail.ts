import { DatePipe, DecimalPipe } from '@angular/common';
import { Component, effect, inject, input } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { RouterLink } from '@angular/router';
import { TenderDetailFacade } from '@shared/facades/tender-facade/tender-detail';
import { MetaItem } from '@shared/ui/data-display/meta-item/meta-item';
import { StatusLabel } from '@shared/ui/data-display/status-label/status-label';
import { DetailSection } from '@shared/ui/description-list/detail-section/detail-section';
import { InfoList } from '@shared/ui/description-list/info-list/info-list';
import { InfoRow } from '@shared/ui/description-list/info-row/info-row';
import { SubItem } from '@shared/ui/description-list/sub-item/sub-item';
import { SubList } from '@shared/ui/description-list/sub-list/sub-list';
import { SpinnerLoader } from '@shared/ui/loaders/spinner-loader/spinner-loader';
import { ContentCardShell } from '@shared/ui/wrappers/content-card-shell/content-card-shell';
import {
  contractDetailLink,
  lotDetailLink,
  noticeDetailLink,
  organizationDetailLink,
} from '@shared/utils/detail-links';

@Component({
  imports: [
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
    ContentCardShell,
  ],
  selector: 'app-tender-detail',
  styleUrl: './tender-detail.scss',
  templateUrl: './tender-detail.html',
})
export class TenderDetail {
  protected readonly tenderDetail = inject(TenderDetailFacade);
  protected readonly contractLink = contractDetailLink;
  protected readonly lotLink = lotDetailLink;
  protected readonly noticeLink = noticeDetailLink;
  protected readonly organizationLink = organizationDetailLink;
  readonly id = input.required<string>();

  private readonly watchId = effect(() => {
    this.tenderDetail.tenderId.set(this.id());
  });
}

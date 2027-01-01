import { DatePipe, DecimalPipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, effect, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { RouterLink } from '@angular/router';
import { LotDetailFacade } from '@shared/facades/lot-detail-facade/lot-detail-facade';
import { MetaItem } from '@shared/ui/data-display/meta-item/meta-item';
import { StatusLabel } from '@shared/ui/data-display/status-label/status-label';
import { DetailSection } from '@shared/ui/description-list/detail-section/detail-section';
import { InfoList } from '@shared/ui/description-list/info-list/info-list';
import { InfoRow } from '@shared/ui/description-list/info-row/info-row';
import { SubItem } from '@shared/ui/description-list/sub-item/sub-item';
import { SubList } from '@shared/ui/description-list/sub-list/sub-list';
import { SpinnerLoader } from '@shared/ui/loaders/spinner-loader/spinner-loader';
import { input } from '@angular/core';
import { ContentCardShell } from '@shared/ui/wrappers/content-card-shell/content-card-shell';
import { organizationDetailLink } from '@shared/utils/detail-links';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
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
  selector: 'app-lot-detail',
  styleUrl: './lot-detail.scss',
  templateUrl: './lot-detail.html',
})
export class LotDetail {
  protected readonly lotDetailFacade = inject(LotDetailFacade);
  protected readonly organizationLink = organizationDetailLink;
  readonly id = input.required<string>();

  private readonly watchId = effect(() => {
    this.lotDetailFacade.lotId.set(this.id());
  });
}

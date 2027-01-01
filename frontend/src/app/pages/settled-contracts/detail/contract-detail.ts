import { DatePipe, DecimalPipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, effect, inject, input } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { RouterLink } from '@angular/router';
import { ContractsDetail } from '@shared/facades/settled-contracts/detail/contracts-detail';
import { MetaItem } from '@shared/ui/data-display/meta-item/meta-item';
import { DetailSection } from '@shared/ui/description-list/detail-section/detail-section';
import { InfoList } from '@shared/ui/description-list/info-list/info-list';
import { InfoRow } from '@shared/ui/description-list/info-row/info-row';
import { SubItem } from '@shared/ui/description-list/sub-item/sub-item';
import { SubList } from '@shared/ui/description-list/sub-list/sub-list';
import { ContentCardShell } from '@shared/ui/wrappers/content-card-shell/content-card-shell';
import { SpinnerLoader } from '@shared/ui/loaders/spinner-loader/spinner-loader';
import { StatusLabel } from '@shared/ui/data-display/status-label/status-label';
import { EllipsisDirective } from '@shared/directives/ellipsis.directive';
import { lotDetailLink, organizationDetailLink } from '@shared/utils/detail-links';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [
    ContentCardShell,
    DatePipe,
    DecimalPipe,
    DetailSection,
    EllipsisDirective,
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
  ],
  selector: 'app-contract-detail',
  styleUrl: './contract-detail.scss',
  templateUrl: './contract-detail.html',
})
export class ContractDetail {
  protected readonly contractsDetail = inject(ContractsDetail);
  protected readonly lotLink = lotDetailLink;
  protected readonly organizationLink = organizationDetailLink;

  readonly id = input.required<string>();

  private readonly watchId = effect(() => {
    this.contractsDetail.settledContractId.set(this.id());
  });
}

import { CurrencyPipe, DecimalPipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { MatCardModule } from '@angular/material/card';
import { MatChipsModule } from '@angular/material/chips';
import { MatIconModule } from '@angular/material/icon';
import { OrganizationDetailFacade } from '@shared/facades/organizations/detail-facade/organization-detail-facade';
import { SpinnerLoader } from '@shared/ui/loaders/spinner-loader/spinner-loader';
import { RouterLink } from '@angular/router';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [
    CurrencyPipe,
    DecimalPipe,
    MatCardModule,
    MatChipsModule,
    MatIconModule,
    SpinnerLoader,
    RouterLink,
  ],
  selector: 'app-organization-summary',
  styleUrl: './organization-summary.component.scss',
  templateUrl: './organization-summary.component.html',
})
export class OrganizationSummaryComponent {
  protected readonly facade = inject(OrganizationDetailFacade);
}

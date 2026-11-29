import { CurrencyPipe, DatePipe, DecimalPipe, PercentPipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatExpansionModule } from '@angular/material/expansion';
import { MatIconModule } from '@angular/material/icon';
import { RouterLink } from '@angular/router';
import { OrganizationSummaryFacade } from '@shared/facades/organizations/organization-detail/organization-summary-facade/organization-summary-facade';
import { SpinnerLoader } from '@shared/ui/loaders/spinner-loader/spinner-loader';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [
    CurrencyPipe,
    DatePipe,
    DecimalPipe,
    MatButtonModule,
    MatExpansionModule,
    MatIconModule,
    PercentPipe,
    RouterLink,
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

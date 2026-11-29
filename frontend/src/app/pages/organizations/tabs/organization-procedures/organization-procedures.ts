import { CurrencyPipe, DatePipe, DecimalPipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatExpansionModule } from '@angular/material/expansion';
import { MatIconModule } from '@angular/material/icon';
import { MatPaginatorModule } from '@angular/material/paginator';
import { OrganizationProceduresFacade } from '@shared/facades/organizations/organization-detail/organization-procedure-facade/organization-procedures-facade';
import { ProgressBar } from '@shared/ui/loaders/progress-bar/progress-bar';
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
    MatPaginatorModule,
    ProgressBar,
    SpinnerLoader,
  ],
  selector: 'app-organization-procedures',
  styleUrl: './organization-procedures.scss',
  templateUrl: './organization-procedures.html',
})
export class OrganizationProcedures {
  protected readonly facade = inject(OrganizationProceduresFacade);
}

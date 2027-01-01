import { Component, inject } from '@angular/core';
import { rxResource } from '@angular/core/rxjs-interop';
import { SettledContractFacade } from '@shared/facades/settled-contracts/list/settled-contract-facade';
import { RouterLink } from '@angular/router';
import { SectionCard } from '@shared/ui/section-card/section-card';
import { CurrencyPipe } from '@angular/common';
import { contractDetailLink } from '@shared/utils/detail-links';

@Component({
  imports: [CurrencyPipe, RouterLink, SectionCard],
  selector: 'app-latest-contracts',
  styleUrl: './latest-contracts.scss',
  templateUrl: './latest-contracts.html',
})
export class LatestContracts {
  private readonly facade = inject(SettledContractFacade);
  protected readonly contractLink = contractDetailLink;

  protected readonly contracts = rxResource({
    stream: () =>
      this.facade.getAllSettledContracts({
        page: 1,
        per_page: 5,
        sort: 'conclusion_date',
        direction: 'desc',
        only_current: true,
      }),
  });
}

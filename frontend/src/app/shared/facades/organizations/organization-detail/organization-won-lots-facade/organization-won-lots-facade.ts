import { inject, Service, signal, linkedSignal } from '@angular/core';
import { rxResource } from '@angular/core/rxjs-interop';
import { OrganizationDetailService } from '@generated';
import { OrganizationDetailStore } from '@shared/facades/organizations/organization-detail/organization-detail-store';

@Service()
export class OrganizationWonLotsFacade {
  private readonly api = inject(OrganizationDetailService);
  private readonly store = inject(OrganizationDetailStore);

  readonly perPageWonLots = signal(25);
  readonly pageWonLots = linkedSignal({
    source: () => ({ id: this.store.organizationId(), perPage: this.perPageWonLots() }),
    computation: () => 1,
  });

  private readonly wonLotsResource = rxResource({
    params: () => {
      const organization = this.store.organizationId();

      return organization
        ? { organization, page: this.pageWonLots(), per_page: this.perPageWonLots() }
        : undefined;
    },
    stream: ({ params }) =>
      this.store.get(
        params.organization,
        `won-lots:${params.page.toString()}: ${params.per_page.toString()}`,
        () => this.api.organizationDetailWonLots(params),
      ),
  });

  readonly wonLots = this.wonLotsResource.value;
  readonly isLoadingWonLots = this.wonLotsResource.isLoading;
  readonly errorWonLots = this.wonLotsResource.error;
  readonly reloadWonLots = (): boolean => this.wonLotsResource.reload();
}

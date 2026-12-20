import { inject, Service, signal, linkedSignal } from '@angular/core';
import { rxResource } from '@angular/core/rxjs-interop';
import { OrganizationDetailService } from '@generated';
import { OrganizationDetailStore } from '@shared/facades/organizations/organization-detail/organization-detail-store';
import { PageSize } from '@shared/config/tables/models/paginated.model';

@Service()
export class OrganizationTendersFacade {
  private readonly api = inject(OrganizationDetailService);
  private readonly store = inject(OrganizationDetailStore);

  readonly perPageTenders = signal<PageSize>(25);
  readonly pageTenders = linkedSignal({
    source: () => ({ id: this.store.organizationId(), perPage: this.perPageTenders() }),
    computation: () => 1,
  });

  private readonly tendersResource = rxResource({
    params: () => {
      const organization = this.store.organizationId();

      return organization
        ? { organization, page: this.pageTenders(), per_page: this.perPageTenders() }
        : undefined;
    },
    stream: ({ params }) =>
      this.store.get(
        params.organization,
        `tenders:${params.page.toString()}:${params.per_page.toString()}`,
        () => this.api.organizationDetailTenders(params),
      ),
  });

  readonly tenders = this.tendersResource.value;
  readonly isLoadingTenders = this.tendersResource.isLoading;
  readonly errorTenders = this.tendersResource.error;
  readonly reloadTenders = (): boolean => this.tendersResource.reload();
}

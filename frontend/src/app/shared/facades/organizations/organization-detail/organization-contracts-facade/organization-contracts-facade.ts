import { inject, Service, signal, linkedSignal } from '@angular/core';
import { rxResource } from '@angular/core/rxjs-interop';
import { OrganizationDetailService } from '@generated';
import { OrganizationDetailStore } from '@shared/facades/organizations/organization-detail/organization-detail-store';
import type { NoticeLotResource, OrganizationResource, SettledContractResource } from '@generated';
import { PageSize } from '@shared/config/tables/models/paginated.model';

interface ContractView {
  suppliers: OrganizationResource[];
  lots: NoticeLotResource[];
}

type ContractsRole = 'buyer' | 'supplier';

@Service()
export class OrganizationContractsFacade {
  private readonly api = inject(OrganizationDetailService);
  private readonly store = inject(OrganizationDetailStore);

  readonly perPageContracts = signal<PageSize>(25);
  readonly contractsRole = signal<ContractsRole>('buyer');
  readonly pageContracts = linkedSignal({
    source: () => ({
      id: this.store.organizationId(),
      perPage: this.perPageContracts(),
      role: this.contractsRole(),
    }),
    computation: () => 1,
  });

  private readonly contractsResource = rxResource({
    params: () => {
      const organization = this.store.organizationId();

      return organization
        ? {
            organization,
            page: this.pageContracts(),
            per_page: this.perPageContracts(),
            role: this.contractsRole(),
          }
        : undefined;
    },
    stream: ({ params }) =>
      this.store.get(
        params.organization,
        `contracts:${params.role}:${params.page.toString()}:${params.per_page.toString()}`,
        () => this.api.organizationDetailContracts(params),
      ),
  });

  readonly contractView = (contract: SettledContractResource): ContractView => {
    const tenders = contract.tenders ?? [];

    return {
      suppliers: [
        ...new Map(
          tenders.flatMap((t) => t.organizations ?? []).map((org) => [org.id, org] as const),
        ).values(),
      ],
      lots: tenders.flatMap((t) => (t.lot ? [t.lot] : [])),
    };
  };

  readonly contracts = this.contractsResource.value;
  readonly isLoadingContracts = this.contractsResource.isLoading;
  readonly errorContracts = this.contractsResource.error;
  readonly reloadContracts = (): boolean => this.contractsResource.reload();
  readonly organizationId = this.store.organizationId;
}

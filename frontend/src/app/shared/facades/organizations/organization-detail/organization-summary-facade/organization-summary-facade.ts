import { computed, inject, Service } from '@angular/core';
import { rxResource } from '@angular/core/rxjs-interop';
import { OrganizationDetailService } from '@generated';
import { OrganizationDetailStore } from '@shared/facades/organizations/organization-detail/organization-detail-store';

@Service()
export class OrganizationSummaryFacade {
  private readonly api = inject(OrganizationDetailService);
  private readonly store = inject(OrganizationDetailStore);

  private readonly summaryResource = rxResource({
    params: () => {
      const organization = this.store.organizationId();

      return organization ? { organization } : undefined;
    },
    stream: ({ params }) =>
      this.store.get(params.organization, 'summary', () =>
        this.api.organizationDetailSummary(params),
      ),
  });

  readonly summary = this.summaryResource.value;
  readonly isLoadingSummary = this.summaryResource.isLoading;
  readonly errorSummary = this.summaryResource.error;
  readonly title = computed(() =>
    this.summaryResource.hasValue()
      ? (this.summaryResource.value().data.organization.name ?? '')
      : '',
  );

  readonly reloadSummary = (): void => {
    this.store.invalidate('summary');
    this.summaryResource.reload();
  };
}

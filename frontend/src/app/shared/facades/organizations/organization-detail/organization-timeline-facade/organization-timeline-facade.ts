import { inject, Service } from '@angular/core';
import { rxResource } from '@angular/core/rxjs-interop';
import { OrganizationDetailService } from '@generated';
import { OrganizationDetailStore } from '@shared/facades/organizations/organization-detail/organization-detail-store';

@Service()
export class OrganizationTimelineFacade {
  private readonly api = inject(OrganizationDetailService);
  private readonly store = inject(OrganizationDetailStore);

  private readonly timelineResource = rxResource({
    params: () => {
      const organization = this.store.organizationId();

      return organization ? { organization } : undefined;
    },
    stream: ({ params }) =>
      this.store.get(params.organization, 'timeline', () =>
        this.api.organizationDetailTimeline(params),
      ),
  });

  readonly timeline = this.timelineResource.value;
  readonly isLoadingTimeline = this.timelineResource.isLoading;
  readonly errorTimeline = this.timelineResource.error;
  readonly reloadTimeline = (): boolean => this.timelineResource.reload();
}

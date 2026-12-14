import { computed, inject, Service } from '@angular/core';
import { rxResource } from '@angular/core/rxjs-interop';
import { OrganizationDetailService, OrganizationTimelineResource } from '@generated';
import { OrganizationDetailStore } from '@shared/facades/organizations/organization-detail/organization-detail-store';
import { map, Observable } from 'rxjs';

export type BuyerTimelinePoint = OrganizationTimelineResource['as_buyer'][number];
export type SupplierTimelinePoint = OrganizationTimelineResource['as_supplier'][number];

function fillYears<T extends { year: number }>(items: T[], empty: (year: number) => T): T[] {
  if (items.length === 0) {
    return [];
  }
  const byYear = new Map(items.map((i) => [i.year, i]));
  const min = items[0].year;
  const max = items[items.length - 1].year;

  return Array.from({ length: max - min + 1 }, (_, i) => {
    const year = min + i;

    return byYear.get(year) ?? empty(year);
  });
}

@Service()
export class OrganizationTimelineFacade {
  private readonly api = inject(OrganizationDetailService);
  private readonly store = inject(OrganizationDetailStore);

  private readonly timelineResource = rxResource({
    params: () => {
      const organization = this.store.organizationId();

      return organization ? { organization } : undefined;
    },
    stream: ({ params }): Observable<OrganizationTimelineResource> =>
      this.store.get(params.organization, 'timeline', () =>
        this.api.organizationDetailTimeline(params).pipe(map((res) => res.data)),
      ),
  });

  readonly timeline = this.timelineResource.value;
  readonly isLoadingTimeline = this.timelineResource.isLoading;
  readonly errorTimeline = this.timelineResource.error;
  readonly reloadTimeline = (): boolean => {
    this.store.invalidate('timeline');

    return this.timelineResource.reload();
  };

  readonly buyerSeries = computed<BuyerTimelinePoint[]>(() =>
    fillYears(this.timeline()?.as_buyer ?? [], (year) => ({
      year,
      procedures_count: 0,
      estimated_value: 0,
      awarded_value: 0,
    })),
  );

  readonly supplierSeries = computed<SupplierTimelinePoint[]>(() =>
    fillYears(this.timeline()?.as_supplier ?? [], (year) => ({
      year,
      won_lots_count: 0,
      won_value: 0,
    })),
  );

  readonly hasBuyerActivity = computed(() => this.buyerSeries().length > 0);
  readonly hasSupplierActivity = computed(() => this.supplierSeries().length > 0);
  readonly hasAnyActivity = computed(() => this.hasBuyerActivity() || this.hasSupplierActivity());
}

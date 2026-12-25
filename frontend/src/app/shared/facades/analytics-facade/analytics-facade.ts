import { httpResource } from '@angular/common/http';
import { Injectable, computed, inject } from '@angular/core';
import { rxResource } from '@angular/core/rxjs-interop';
import { AnalyticService } from '@generated';
import type { RegionGeoJson } from '@shared/ui/charts/region-echart/region-echart';

@Injectable()
export class AnalyticsFacade {
  private readonly api = inject(AnalyticService);

  private readonly geoResource = httpResource<RegionGeoJson>(() => 'geojson/sk-nuts3.json');
  private readonly regionResource = rxResource({
    stream: () => this.api.analyticRegionSpending({ level: 3 }),
  });

  private readonly yearlyResource = rxResource({
    stream: () => this.api.analyticYearlyAwards(),
  });

  readonly geoJson = computed(() =>
    this.geoResource.hasValue() ? this.geoResource.value() : null,
  );

  readonly regions = computed(() =>
    this.regionResource.hasValue() ? this.regionResource.value().items : [],
  );

  readonly unassigned = computed(() =>
    this.regionResource.hasValue() ? this.regionResource.value().unassigned : null,
  );

  readonly yearly = computed(() =>
    this.yearlyResource.hasValue() ? this.yearlyResource.value() : [],
  );

  readonly regionsLoading = computed(
    () => this.geoResource.isLoading() || this.regionResource.isLoading(),
  );

  readonly regionsFailed = computed(
    () => !!this.geoResource.error() || !!this.regionResource.error(),
  );

  readonly yearlyLoading = this.yearlyResource.isLoading;
  readonly yearlyFailed = computed(() => !!this.yearlyResource.error());
}

import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { OrganizationTimelineFacade } from '@shared/facades/organizations/organization-detail/organization-timeline-facade/organization-timeline-facade';
import { BarChart } from '@shared/ui/charts/bar-chart/bar-chart';
import {
  buyerTimelineChartConfig,
  supplierTimelineChartConfig,
} from '@shared/ui/charts/configs/organization-timeline-chart.config';
import { SpinnerLoader } from '@shared/ui/loaders/spinner-loader/spinner-loader';
import { OrganizationRelatedLinks } from '../organization-related-links/organization-related-links';

@Component({
  selector: 'app-organization-timeline',
  imports: [BarChart, MatButtonModule, MatIconModule, SpinnerLoader, OrganizationRelatedLinks],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './organization-timeline.html',
  styleUrl: './organization-timeline.scss',
})
export class OrganizationTimeline {
  protected readonly facade = inject(OrganizationTimelineFacade);
  protected readonly buyerChartConfig = buyerTimelineChartConfig;
  protected readonly supplierChartConfig = supplierTimelineChartConfig;
}

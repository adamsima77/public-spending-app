import { CurrencyPipe } from '@angular/common';
import { Component, inject } from '@angular/core';
import { MatCardModule } from '@angular/material/card';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { BarChart } from '@shared/ui/charts/bar-chart/bar-chart';
import type { BarChartConfig } from '@shared/ui/charts/bar-chart/bar-chart-config';
import { RegionEchart } from '@shared/ui/charts/region-echart/region-echart';
import { AnalyticsFacade } from '@shared/facades/analytics-facade/analytics-facade';
import { SectionCard } from '@shared/ui/section-card/section-card';

type YearlyAward = ReturnType<AnalyticsFacade['yearly']>[number];

@Component({
  selector: 'app-home-analytics',
  imports: [CurrencyPipe, MatCardModule, MatProgressBarModule, BarChart, RegionEchart, SectionCard],
  providers: [AnalyticsFacade],
  templateUrl: './home-analytics.html',
  styleUrl: './home-analytics.scss',
})
export class HomeAnalytics {
  protected readonly facade = inject(AnalyticsFacade);

  protected readonly yearlyConfig: BarChartConfig<YearlyAward> = {
    title: 'Vývoj po rokoch',
    subtitle: 'Oznámenia s víťazom podľa roka zverejnenia',
    label: (row) => String(row.year),
    series: [
      { label: 'Počet oznámení', value: (row) => row.count, axis: 'count', colorIndex: 1 },
      { label: 'Vysúťažená suma', value: (row) => row.value, axis: 'value', colorIndex: 2 },
    ],
    countAxisTitle: 'Počet',
    valueAxisTitle: 'EUR',
  };
}

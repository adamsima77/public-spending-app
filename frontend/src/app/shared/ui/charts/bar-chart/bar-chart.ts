import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';
import { BaseChartDirective, provideCharts, withDefaultRegisterables } from 'ng2-charts';
import type { ChartData, ChartOptions } from 'chart.js';
import type { BarChartConfig } from './bar-chart-config';
import {
  applyChartTheme,
  chartColor,
  formatCompactEur,
  tokenPx,
} from '@shared/ui/charts/chart-theme';

@Component({
  selector: 'app-bar-chart',
  imports: [BaseChartDirective],
  providers: [provideCharts(withDefaultRegisterables())],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './bar-chart.html',
  styleUrl: './bar-chart.scss',
})
export class BarChart<T> {
  constructor() {
    applyChartTheme();
  }

  readonly data = input.required<readonly T[]>();
  readonly config = input.required<BarChartConfig<T>>();
  readonly width = input('100%');
  readonly height = input('var(--chart-height)');

  protected readonly chartData = computed<ChartData<'bar'>>(() => {
    const points = this.data();
    const config = this.config();

    return {
      labels: points.map(config.label),
      datasets: config.series.map((series) => ({
        label: series.label,
        data: points.map(series.value),
        backgroundColor: chartColor(series.colorIndex),
        borderColor: chartColor(series.colorIndex),
        borderRadius: tokenPx('--radius-sm'),
        yAxisID: series.axis,
      })),
    };
  });

  protected readonly options = computed<ChartOptions<'bar'>>(() => {
    const config = this.config();

    return {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { position: 'bottom' },
        tooltip: {
          callbacks: {
            label: (context) => {
              const series = config.series.find((item) => item.label === context.dataset.label);
              const value = context.parsed.y ?? 0;

              return series?.axis === 'value'
                ? `${String(context.dataset.label)}: ${formatCompactEur.format(value)}`
                : `${String(context.dataset.label)}: ${String(value)}`;
            },
          },
        },
      },
      scales: {
        count: {
          type: 'linear',
          position: 'left',
          beginAtZero: true,
          ticks: { precision: 0 },
          title: { display: true, text: config.countAxisTitle },
        },
        value: {
          type: 'linear',
          position: 'right',
          beginAtZero: true,
          grid: { drawOnChartArea: false },
          ticks: { callback: (value) => formatCompactEur.format(Number(value)) },
          title: { display: true, text: config.valueAxisTitle },
        },
      },
    };
  });
}

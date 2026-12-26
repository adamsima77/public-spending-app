import {
  ChangeDetectionStrategy,
  Component,
  afterNextRender,
  computed,
  input,
  output,
  signal,
} from '@angular/core';
import { BarChart, MapChart } from 'echarts/charts';
import { GridComponent, TooltipComponent } from 'echarts/components';
import * as echarts from 'echarts/core';
import type { EChartsCoreOption, ECElementEvent } from 'echarts/core';
import { CanvasRenderer } from 'echarts/renderers';
import type { FeatureCollection, Geometry } from 'geojson';
import { NgxEchartsDirective, provideEchartsCore } from 'ngx-echarts';

echarts.use([MapChart, BarChart, GridComponent, TooltipComponent, CanvasRenderer]);

export interface RegionProps {
  code: string;
  name: string;
}
export type RegionGeoJson = FeatureCollection<Geometry, RegionProps>;
export interface RegionValue {
  code: string;
  value: number;
}

const SHADES = [0.2, 0.4, 0.6, 0.8, 1];

@Component({
  imports: [NgxEchartsDirective],
  providers: [provideEchartsCore({ echarts })],
  changeDetection: ChangeDetectionStrategy.OnPush,
  selector: 'app-region-echart',
  styleUrl: './region-echart.scss',
  templateUrl: './region-echart.html',
})
export class RegionEchart {
  readonly geoJson = input.required<RegionGeoJson>();
  readonly values = input.required<readonly RegionValue[]>();
  readonly selected = input<string | null>(null);
  readonly showBars = input(true);
  readonly formatValue = input<(value: number) => string>((v) =>
    new Intl.NumberFormat('sk-SK', {
      style: 'currency',
      currency: 'EUR',
      notation: 'compact',
    }).format(v),
  );

  readonly regionSelect = output<string>();

  protected readonly legend = computed(() => {
    const sorted = this.rows()
      .flatMap((r) => r.value ?? [])
      .sort((a, b) => a - b);
    const format = this.formatValue();

    return SHADES.flatMap((opacity, bin) => {
      const values = sorted.filter(
        (v) => Math.floor((sorted.indexOf(v) / sorted.length) * SHADES.length) === bin,
      );

      if (!values.length) {
        return [];
      }

      const min = values[0];
      const max = values[values.length - 1];

      return [{ opacity, label: min === max ? format(min) : `${format(min)} – ${format(max)}` }];
    });
  });

  protected readonly colors = signal<{
    main: string;
    empty: string;
    accent: string;
    surface: string;
  } | null>(null);

  private readonly rows = computed(() => {
    const byCode = new Map(this.values().map((v) => [v.code, v.value]));

    return this.geoJson().features.map(({ properties }) => ({
      ...properties,
      value: byCode.get(properties.code),
    }));
  });

  private readonly mapName = computed(() => {
    const geo = this.geoJson();
    const name = `sk-${geo.features.map((f) => f.properties.code).join('-')}`;

    echarts.registerMap(name, geo as Parameters<typeof echarts.registerMap>[1]);

    return name;
  });

  protected readonly mapOptions = computed<EChartsCoreOption>(() => {
    const c = this.colors();

    if (!c) {
      return {};
    }

    const format = this.formatValue();
    const rows = this.rows();
    const sorted = rows.flatMap((r) => r.value ?? []).sort((a, b) => a - b);

    return {
      tooltip: {
        formatter: ({ name }: { name: string }) => {
          const row = rows.find((r) => r.code === name);

          if (!row) {
            return '';
          }

          return `${row.name}: ${row.value === undefined ? 'bez údajov' : format(row.value)}`;
        },
      },
      series: [
        {
          type: 'map',
          map: this.mapName(),
          nameProperty: 'code',
          aspectScale: 0.66,
          selectedMode: false,
          label: { show: false },
          emphasis: { label: { show: false }, itemStyle: { areaColor: c.accent } },
          data: rows.map((r) => {
            const bin =
              r.value === undefined
                ? -1
                : Math.floor((sorted.indexOf(r.value) / sorted.length) * SHADES.length);

            return {
              name: r.code,
              itemStyle: {
                areaColor: bin < 0 ? c.empty : c.main,
                opacity: bin < 0 ? 1 : SHADES[bin],
                borderColor: r.code === this.selected() ? c.accent : c.surface,
                borderWidth: r.code === this.selected() ? 3 : 1,
              },
            };
          }),
        },
      ],
    };
  });

  protected readonly barOptions = computed<EChartsCoreOption>(() => {
    const c = this.colors();

    if (!c) {
      return {};
    }

    const format = this.formatValue();
    const rows = this.rows()
      .filter((r) => r.value !== undefined)
      .sort((a, b) => (a.value ?? 0) - (b.value ?? 0));

    return {
      grid: {
        left: 0,
        right: 70,
        top: 8,
        bottom: 8,
        outerBoundsMode: 'same',
        outerBoundsContain: 'axisLabel',
      },
      xAxis: { type: 'value', show: false },
      yAxis: {
        type: 'category',
        data: rows.map((r) => r.name.replace(' kraj', '')),
        axisLabel: { width: 110, overflow: 'truncate' },
      },
      series: [
        {
          type: 'bar',
          label: {
            show: true,
            position: 'right',
            formatter: (p: { value: number }) => format(p.value),
          },
          data: rows.map((r) => ({
            value: r.value,
            code: r.code,
            itemStyle: { color: r.code === this.selected() ? c.accent : c.main },
          })),
        },
      ],
    };
  });

  constructor() {
    afterNextRender(() => {
      const style = getComputedStyle(document.documentElement);
      const read = (token: string): string => style.getPropertyValue(token).trim();

      this.colors.set({
        main: read('--chart-color-1'),
        empty: read('--color-border'),
        accent: read('--color-warning'),
        surface: read('--color-surface'),
      });
    });
  }

  protected onClick(event: ECElementEvent): void {
    const data = event.data as { code?: string } | undefined;

    this.regionSelect.emit(data?.code ?? event.name);
  }
}

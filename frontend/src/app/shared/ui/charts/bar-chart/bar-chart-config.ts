export type BarChartAxis = 'count' | 'value';

export interface BarChartSeries<T> {
  label: string;
  axis: BarChartAxis;
  colorIndex: number;
  value: (point: T) => number;
}

export interface BarChartConfig<T> {
  title: string;
  subtitle: string;
  label: (point: T) => string;
  countAxisTitle: string;
  valueAxisTitle: string;
  series: readonly BarChartSeries<T>[];
}

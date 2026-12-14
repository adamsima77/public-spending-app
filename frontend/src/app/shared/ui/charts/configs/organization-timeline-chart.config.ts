import type { OrganizationTimelineResource } from '@generated';
import type { BarChartConfig } from '@shared/ui/charts/bar-chart/bar-chart-config';

type BuyerTimelinePoint = OrganizationTimelineResource['as_buyer'][number];
type SupplierTimelinePoint = OrganizationTimelineResource['as_supplier'][number];

export const buyerTimelineChartConfig: BarChartConfig<BuyerTimelinePoint> = {
  title: 'Verejné obstarávania ako kupujúci',
  subtitle: 'Počet postupov a hodnoty podľa roku (EUR)',
  label: (point) => String(point.year),
  countAxisTitle: 'Počet postupov',
  valueAxisTitle: 'Hodnota',
  series: [
    {
      label: 'Počet postupov',
      axis: 'count',
      colorIndex: 1,
      value: (point) => point.procedures_count,
    },
    {
      label: 'Odhadovaná hodnota',
      axis: 'value',
      colorIndex: 4,
      value: (point) => point.estimated_value,
    },
    {
      label: 'Skutočná hodnota',
      axis: 'value',
      colorIndex: 2,
      value: (point) => point.awarded_value,
    },
  ],
};

export const supplierTimelineChartConfig: BarChartConfig<SupplierTimelinePoint> = {
  title: 'Výhry ako dodávateľ',
  subtitle: 'Počet vyhratých lotov a hodnota výhier podľa roku (EUR)',
  label: (point) => String(point.year),
  countAxisTitle: 'Počet lotov',
  valueAxisTitle: 'Hodnota',
  series: [
    {
      label: 'Vyhraté loty',
      axis: 'count',
      colorIndex: 2,
      value: (point) => point.won_lots_count,
    },
    {
      label: 'Hodnota výhier',
      axis: 'value',
      colorIndex: 5,
      value: (point) => point.won_value,
    },
  ],
};

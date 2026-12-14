import { Chart, Plugin, registerables } from 'chart.js';
import { isPlatformBrowser } from '@angular/common';
import { inject, PLATFORM_ID } from '@angular/core';

const PALETTE_SIZE = 6;

function cssVar(name: string, fallback = ''): string {
  if (typeof document === 'undefined') {
    return fallback;
  }
  const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();

  return value || fallback;
}

const rootFontPx = (): number => {
  if (typeof document === 'undefined') {
    return 16;
  }
  const parsed = Number.parseFloat(getComputedStyle(document.documentElement).fontSize);

  return Number.isFinite(parsed) ? parsed : 16;
};

const remToPx = (rem: string): number => {
  const parsed = Number.parseFloat(rem);

  return Number.isFinite(parsed) ? parsed * rootFontPx() : 0;
};

const FALLBACK_COLORS = ['#2563eb', '#16a34a', '#ea580c', '#9333ea', '#0891b2', '#ca8a04'];

export const chartColor = (index: number): string => {
  const normalizedIndex = (((index - 1) % PALETTE_SIZE) + PALETTE_SIZE) % PALETTE_SIZE;

  return cssVar(`--chart-color-${String(normalizedIndex + 1)}`, FALLBACK_COLORS[normalizedIndex]);
};

export const formatCompactEur = new Intl.NumberFormat('sk-SK', {
  style: 'currency',
  currency: 'EUR',
  notation: 'compact',
  maximumFractionDigits: 1,
});

const ARC_TYPES = new Set(['doughnut', 'pie', 'polarArea']);

const tokenPalette: Plugin = {
  id: 'tokenPalette',
  beforeUpdate(chart) {
    const chartType = 'type' in chart.config ? chart.config.type : undefined;

    chart.data.datasets.forEach((dataset, i) => {
      const datasetType = dataset.type ?? chartType;

      if (datasetType && ARC_TYPES.has(datasetType)) {
        dataset.backgroundColor ??= dataset.data.map((_, j) => chartColor(j + 1));

        return;
      }

      const color = chartColor(i + 1);

      dataset.backgroundColor ??= color;
      dataset.borderColor ??= color;
    });
  },
};

export const tokenPx = (name: string): number => {
  const value = cssVar(name);

  if (!value) {
    return 0;
  }

  return value.endsWith('rem') ? remToPx(value) : Number.parseFloat(value);
};

export function applyChartTheme(): void {
  if (!isPlatformBrowser(inject(PLATFORM_ID))) {
    return;
  }

  Chart.register(...registerables, tokenPalette);

  const defaults = Chart.defaults;

  defaults.font.family = cssVar('--font-body', 'sans-serif');
  defaults.font.size = remToPx(cssVar('--font-size-xs', '0.75rem'));
  defaults.color = cssVar('--color-text-secondary', '#4b5563');
  defaults.borderColor = cssVar('--color-border', '#e5e7eb');

  defaults.elements.arc.borderColor = cssVar('--color-surface', '#ffffff');

  defaults.plugins.legend.labels.usePointStyle = true;
  defaults.plugins.legend.labels.boxWidth = 8;

  defaults.plugins.tooltip.backgroundColor = cssVar('--color-primary-dark', '#111827');
  defaults.plugins.tooltip.titleColor = cssVar('--color-text-on-primary', '#ffffff');
  defaults.plugins.tooltip.bodyColor = cssVar('--color-text-on-dark', '#f9fafb');
  defaults.plugins.tooltip.cornerRadius = remToPx('0.5rem');
  defaults.plugins.tooltip.padding = tokenPx('--spacing-3');
}

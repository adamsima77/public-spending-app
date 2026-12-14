import { computed, inject, Service } from '@angular/core';
import { rxResource } from '@angular/core/rxjs-interop';
import { OrganizationDetailService } from '@generated';
import { OrganizationDetailStore } from '@shared/facades/organizations/organization-detail/organization-detail-store';

export interface ExtraField {
  label: string;
  value: string;
}

@Service()
export class OrganizationSummaryFacade {
  private readonly api = inject(OrganizationDetailService);
  private readonly store = inject(OrganizationDetailStore);

  private readonly summaryResource = rxResource({
    params: () => {
      const organization = this.store.organizationId();

      return organization ? { organization } : undefined;
    },
    stream: ({ params }) =>
      this.store.get(params.organization, 'summary', () =>
        this.api.organizationDetailSummary(params),
      ),
  });

  readonly summary = this.summaryResource.value;
  readonly isLoadingSummary = this.summaryResource.isLoading;
  readonly errorSummary = this.summaryResource.error;

  readonly extraFields = computed<ExtraField[]>(() => {
    const fields = this.summary()?.data.organization.extra_fields;

    if (!this.isRecord(fields)) {
      return [];
    }

    return Object.entries(fields).map(([key, value]) => ({
      label: this.formatLabel(key),
      value: this.formatValue(value),
    }));
  });

  readonly title = computed(() =>
    this.summaryResource.hasValue()
      ? (this.summaryResource.value().data.organization.name ?? '')
      : '',
  );

  readonly reloadSummary = (): void => {
    this.store.invalidate('summary');
    this.summaryResource.reload();
  };

  private isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
  }

  private formatLabel(key: string): string {
    return key
      .split('_')
      .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
      .join(' ');
  }

  private formatValue(value: unknown): string {
    if (value === null || value === undefined || value === '') {
      return '—';
    }

    if (typeof value === 'boolean') {
      return value ? 'Áno' : 'Nie';
    }

    if (typeof value === 'object') {
      return JSON.stringify(value, null, 2);
    }

    if (typeof value === 'string' || typeof value === 'number' || typeof value === 'bigint') {
      return String(value);
    }

    return '—';
  }
}

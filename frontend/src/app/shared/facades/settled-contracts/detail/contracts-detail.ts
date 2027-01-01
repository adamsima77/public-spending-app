import { computed, inject, Service, signal } from '@angular/core';
import { rxResource } from '@angular/core/rxjs-interop';
import { NoticeLotResource, OrganizationResource, SettledContractService } from '@generated';

@Service()
export class ContractsDetail {
  private settledContractService = inject(SettledContractService);
  public readonly settledContractId = signal<string>('');

  private readonly settledContractDetail = rxResource({
    params: () => this.settledContractId() || undefined,
    stream: ({ params }) =>
      this.settledContractService.settledContractShow({ settledContract: params }),
  });

  public readonly settledContract = computed(() => this.settledContractDetail.value()?.data);

  public readonly suppliers = computed(() => {
    const unique = new Map<number, OrganizationResource>();

    for (const tender of this.settledContract()?.tenders ?? []) {
      for (const org of tender.organizations ?? []) {
        unique.set(org.id, org);
      }
    }

    return [...unique.values()];
  });

  public readonly lots = computed(() => {
    const unique = new Map<number, NoticeLotResource>();

    for (const tender of this.settledContract()?.tenders ?? []) {
      if (tender.lot) {
        unique.set(tender.lot.id, tender.lot);
      }
    }

    return [...unique.values()];
  });

  public readonly loading = this.settledContractDetail.isLoading;
  public readonly error = this.settledContractDetail.error;
  public readonly reload = (): boolean => this.settledContractDetail.reload();
}

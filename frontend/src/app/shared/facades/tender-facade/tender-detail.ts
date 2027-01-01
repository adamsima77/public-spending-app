import { computed, inject, Service, signal } from '@angular/core';
import { rxResource } from '@angular/core/rxjs-interop';
import { TenderService } from '@generated';

@Service()
export class TenderDetailFacade {
  private tenderService = inject(TenderService);
  public tenderId = signal<string>('');

  private readonly tenderDetail = rxResource({
    params: () => this.tenderId() || undefined,
    stream: ({ params }) => this.tenderService.v1TendersShow({ tender: params }),
  });

  public readonly tender = computed(() => this.tenderDetail.value()?.data);
  public readonly loading = this.tenderDetail.isLoading;
  public readonly error = this.tenderDetail.error;
  public readonly reload = (): boolean => this.tenderDetail.reload();
}

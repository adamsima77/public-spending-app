import { computed, inject, Service, signal } from '@angular/core';
import { rxResource } from '@angular/core/rxjs-interop';
import { NoticeLotService } from '@generated';

@Service()
export class LotDetailFacade {
  private noticeLotService = inject(NoticeLotService);
  public lotId = signal<string>('');

  private readonly lotDetail = rxResource({
    params: () => this.lotId() || undefined,
    stream: ({ params }) => this.noticeLotService.v1NoticeLotsShow({ noticeLot: params }),
  });

  public readonly lot = computed(() => this.lotDetail.value()?.data);
  public readonly loading = this.lotDetail.isLoading;
  public readonly error = this.lotDetail.error;
  public readonly reload = (): boolean => this.lotDetail.reload();
}

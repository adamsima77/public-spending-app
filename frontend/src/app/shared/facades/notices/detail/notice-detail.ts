import { computed, inject, Service, signal } from '@angular/core';
import { rxResource } from '@angular/core/rxjs-interop';
import { NoticeService } from '@generated';

@Service()
export class NoticeDetailFacade {
  private readonly noticeService = inject(NoticeService);
  public noticeId = signal<string>('');
  private readonly noticeDetail = rxResource({
    params: () => this.noticeId() || undefined,
    stream: ({ params }) => this.noticeService.v1NoticesShow({ notice: params }),
  });

  public readonly notice = this.noticeDetail.value;
  public readonly loading = this.noticeDetail.isLoading;
  public readonly error = this.noticeDetail.error;
  public readonly reload = (): boolean => this.noticeDetail.reload();

  public readonly lots = computed(() => {
    const notice = this.notice()?.data;

    if (!notice) {
      return [];
    }

    const results = notice.lot_results ?? [];
    const tenders = notice.lot_tenders ?? [];
    const suppliers = notice.lot_suppliers ?? [];

    return (notice.procedure?.notice_lots ?? []).map((lot) => ({
      lot,
      results: results.filter((r) => r.lot_id === lot.id),
      tenders: tenders.filter((t) => t.lot_id === lot.id),
      winners: suppliers.filter((s) => s.lot_id === lot.id),
    }));
  });

  public readonly newerVersion = computed(() => {
    const notice = this.notice()?.data;

    if (!notice || notice.is_latest) {
      return null;
    }

    return (notice.versions ?? []).find((v) => v.is_latest) ?? null;
  });

  public readonly extraFields = computed(() =>
    Object.entries(this.notice()?.data.extra_fields ?? {}).map(([label, value]) => ({
      label,
      value: typeof value === 'object' ? JSON.stringify(value) : String(value),
    })),
  );
}

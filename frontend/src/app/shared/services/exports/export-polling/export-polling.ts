import { isPlatformBrowser } from '@angular/common';
import { HttpErrorResponse } from '@angular/common/http';
import { effect, inject, PLATFORM_ID, Service, untracked } from '@angular/core';
import { EMPTY, of, timer } from 'rxjs';
import {
  catchError,
  exhaustMap,
  filter,
  finalize,
  map,
  switchMap,
  take,
  takeUntil,
  tap,
} from 'rxjs/operators';
import { ExportService } from '@generated';
import { ToastService } from '@shared/services/toast-service/toast-service';
import { ExportState } from '@shared/services/exports/export-state/export-state';

const POLL_MS = 2000;
const GIVE_UP_MS = 5 * 60_000;

@Service()
export class ExportPolling {
  private readonly api = inject(ExportService);
  private readonly state = inject(ExportState);
  private readonly toast = inject(ToastService);
  private readonly active = new Set<string>();

  constructor() {
    if (!isPlatformBrowser(inject(PLATFORM_ID))) {
      return;
    }

    effect(() => {
      const ids = this.state.pollingIds();

      untracked(() => ids.forEach((id) => this.poll(id)));
    });
  }

  private poll(id: string): void {
    if (this.active.has(id)) {
      return;
    }
    this.active.add(id);

    timer(0, POLL_MS)
      .pipe(
        exhaustMap(() =>
          this.api.exportShow({ export: id }).pipe(
            map(({ data }) => data),
            catchError((e: HttpErrorResponse) => (e.status === 404 ? of(null) : EMPTY)),
          ),
        ),
        filter((data) => data === null || data.status === 'done' || data.status === 'failed'),
        take(1),
        takeUntil(timer(GIVE_UP_MS)),
        switchMap((data) => {
          if (data?.status === 'done') {
            return this.api.v1ExportsDownload$Response({ export: id });
          }

          this.state.remove(id);

          if (data?.status === 'failed') {
            this.toast.error('Export zlyhal. Skúste ho spustiť znova.');
          }

          return EMPTY;
        }),
        tap((response) => {
          const header = response.headers.get('content-disposition');
          const fileName = header?.match(/filename="?([^";]+)"?/)?.[1] ?? `export-${id}`;

          this.save(response.body, fileName);
          this.state.remove(id);
          this.toast.success('Export je stiahnutý.');
        }),
        catchError(() => {
          this.state.remove(id);
          this.toast.error('Export sa nepodarilo stiahnuť. Spustite ho znova.');

          return EMPTY;
        }),
        finalize(() => this.active.delete(id)),
      )
      .subscribe();
  }

  private save(blob: Blob, fileName: string): void {
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = fileName;
    link.click();
    setTimeout(() => URL.revokeObjectURL(url));
  }
}

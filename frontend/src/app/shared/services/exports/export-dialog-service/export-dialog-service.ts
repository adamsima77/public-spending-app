import { inject, Service, signal } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { EMPTY, Observable } from 'rxjs';
import { catchError, filter, finalize, switchMap, tap } from 'rxjs/operators';
import { ToastService } from '@shared/services/toast-service/toast-service';
import { ExportDialog, ExportDialogData } from '@shared/ui/export-dialog/export-dialog';
import { ExportState } from '@shared/services/exports/export-state/export-state';
import { ExportFormat } from '@generated';

export interface ExportRequest extends ExportDialogData {
  create: (format: ExportFormat) => Observable<{ data: { id: string } }>;
}

@Service()
export class ExportDialogService {
  private readonly dialog = inject(MatDialog);
  private readonly toast = inject(ToastService);
  private readonly state = inject(ExportState);

  private readonly _creating = signal(false);
  readonly creating = this._creating.asReadonly();

  open({ create, ...data }: ExportRequest): void {
    this.dialog
      .open<ExportDialog, ExportDialogData, ExportFormat>(ExportDialog, {
        width: '400px',
        maxWidth: 'calc(100vw - 32px)',
        data,
      })
      .afterClosed()
      .pipe(
        filter((format): format is ExportFormat => !!format),
        tap(() => this._creating.set(true)),
        switchMap((format) =>
          create(format).pipe(
            tap(({ data: created }) => {
              this.state.add(created.id);
              this.toast.info('Export sa pripravuje, po dokončení sa stiahne.');
            }),
            catchError(() => {
              this.toast.error('Export sa nepodarilo spustiť. Skúste to znova.');

              return EMPTY;
            }),
            finalize(() => this._creating.set(false)),
          ),
        ),
      )
      .subscribe();
  }
}

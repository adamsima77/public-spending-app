import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { catchError, retry, throwError, timer } from 'rxjs';
import { ToastService } from '@shared/services/toast-service/toast-service';

export const httpErrorInterceptor: HttpInterceptorFn = (req, next) => {
  const toastService = inject(ToastService);

  return next(req).pipe(
    retry({
      count: 2,
      delay: (error: HttpErrorResponse, retryCount) => {
        if (error.status === 429) {
          const retryAfter = error.headers.get('Retry-After');
          const delayMs = retryAfter ? Number(retryAfter) * 1000 : retryCount * 2000;

          return timer(delayMs);
        }

        if ([502, 503, 504].includes(error.status) && req.method === 'GET') {
          return timer(retryCount * 1500);
        }

        return throwError(() => error);
      },
    }),
    catchError((error: HttpErrorResponse) => {
      if (error.status === 0) {
        toastService.error('Chýba internetové pripojenie.');
      } else if (error.status === 429) {
        toastService.warning('Prekročený limit požiadaviek. Skúste to neskôr.');
      } else if (error.status >= 500) {
        toastService.error('Chyba na strane servera. Skúste to neskôr.');
      }

      return throwError(() => error);
    }),
  );
};

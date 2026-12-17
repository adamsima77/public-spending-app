import { HttpInterceptorFn } from '@angular/common/http';
import { inject, InjectionToken } from '@angular/core';

export const SSR_API_URL = new InjectionToken<string | null>('SSR_API_URL', {
  factory: () => null,
});

const PUBLIC_API_ORIGIN = 'http://localhost:8000'; //Hardcoded value need env var

export const ssrApiUrlInterceptor: HttpInterceptorFn = (req, next) => {
  const internalUrl = inject(SSR_API_URL);

  if (!internalUrl || !req.url.startsWith(PUBLIC_API_ORIGIN)) {
    return next(req);
  }

  return next(req.clone({ url: req.url.replace(PUBLIC_API_ORIGIN, internalUrl) }));
};

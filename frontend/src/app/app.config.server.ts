import { mergeApplicationConfig, ApplicationConfig } from '@angular/core';
import { provideServerRendering } from '@angular/ssr';
import { appConfig } from './app.config';
import { SSR_API_URL } from '@shared/interceptors/ssr-interceptor/ssr-api-url.interceptor';

const serverConfig: ApplicationConfig = {
  providers: [
    provideServerRendering(),
    { provide: SSR_API_URL, useValue: process.env['SSR_API_URL'] ?? null },
  ],
};

export const config = mergeApplicationConfig(appConfig, serverConfig);

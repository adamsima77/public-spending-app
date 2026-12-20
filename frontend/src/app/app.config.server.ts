import { mergeApplicationConfig, ApplicationConfig } from '@angular/core';
import { provideServerRendering, withRoutes } from '@angular/ssr';
import { appConfig } from './app.config';
import { serverRoutes } from './app.routes.server';
import { SSR_API_URL } from '@shared/interceptors/ssr-interceptor/ssr-api-url.interceptor';

const serverConfig: ApplicationConfig = {
  providers: [
    provideServerRendering(withRoutes(serverRoutes)),
    { provide: SSR_API_URL, useValue: process.env['SSR_API_URL'] ?? null },
  ],
};

export const config = mergeApplicationConfig(appConfig, serverConfig);

import { ApplicationConfig, mergeApplicationConfig } from '@angular/core';
import { provideServerRendering, withRoutes } from '@angular/ssr';
import { SSR_API_URL } from '@shared/interceptors/ssr-api-url.interceptor';
import { appConfig } from './app.config';
import { serverRoutes } from './app.routes.server';

const serverConfig: ApplicationConfig = {
  providers: [
    provideServerRendering(withRoutes(serverRoutes)),
    { provide: SSR_API_URL, useValue: process.env['SSR_API_URL'] ?? 'http://backend:8000' },
  ],
};

export const config = mergeApplicationConfig(appConfig, serverConfig);

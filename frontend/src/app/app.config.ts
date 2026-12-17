import {
  ApplicationConfig,
  LOCALE_ID,
  provideAppInitializer,
  provideBrowserGlobalErrorListeners,
} from '@angular/core';
import { registerLocaleData } from '@angular/common';
import localeSk from '@angular/common/locales/sk';
import { provideHttpClient, withInterceptors } from '@angular/common/http';
import { MatPaginatorIntl } from '@angular/material/paginator';
import { provideClientHydration } from '@angular/platform-browser';
import { provideRouter, withComponentInputBinding } from '@angular/router';
import { provideCharts, withDefaultRegisterables } from 'ng2-charts';
import { ssrApiUrlInterceptor } from '@shared/interceptors/ssr-interceptor/ssr-api-url.interceptor';
import { environment } from '../environments/environment';
import { routes } from './app.routes';
import { provideApiConfiguration } from './generated';
import { SlovakPaginatorIntl } from './shared/translations/slovak-paginator-intl';
import { applyChartTheme } from '@shared/ui/charts/chart-theme';
import { httpErrorInterceptor } from '@shared/interceptors/error-interceptor/http-error.interceptor';
import { withInMemoryScrolling } from '@angular/router';

registerLocaleData(localeSk);

export const appConfig: ApplicationConfig = {
  providers: [
    provideBrowserGlobalErrorListeners(),

    provideRouter(
      routes,
      withComponentInputBinding(),
      withInMemoryScrolling({
        scrollPositionRestoration: 'top',
        anchorScrolling: 'enabled',
      }),
    ),
    provideHttpClient(withInterceptors([ssrApiUrlInterceptor, httpErrorInterceptor])),
    provideApiConfiguration(environment.apiUrl),
    provideClientHydration(),
    provideAppInitializer(applyChartTheme),
    provideCharts(withDefaultRegisterables()),
    { provide: MatPaginatorIntl, useClass: SlovakPaginatorIntl },
    { provide: LOCALE_ID, useValue: 'sk' },
  ],
};

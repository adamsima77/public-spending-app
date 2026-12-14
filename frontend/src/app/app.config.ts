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
import {
  ActivatedRouteSnapshot,
  provideRouter,
  withComponentInputBinding,
  withViewTransitions,
} from '@angular/router';
import { provideCharts, withDefaultRegisterables } from 'ng2-charts';
import { ssrApiUrlInterceptor } from '@shared/interceptors/ssr-api-url.interceptor';
import { environment } from '../environments/environment';
import { routes } from './app.routes';
import { provideApiConfiguration } from './generated';
import { SlovakPaginatorIntl } from './shared/translations/slovak-paginator-intl';
import { applyChartTheme } from '@shared/ui/charts/chart-theme';

registerLocaleData(localeSk);

const leaf = (route: ActivatedRouteSnapshot): ActivatedRouteSnapshot =>
  route.firstChild ? leaf(route.firstChild) : route;

export const appConfig: ApplicationConfig = {
  providers: [
    provideBrowserGlobalErrorListeners(),
    provideRouter(
      routes,
      withComponentInputBinding(),
      withViewTransitions({
        skipInitialTransition: true,
        onViewTransitionCreated: ({ transition, from, to }) => {
          if (leaf(from).routeConfig === leaf(to).routeConfig) {
            transition.skipTransition();
            void transition.ready.catch(() => undefined);
            void transition.finished.catch(() => undefined);
            void transition.updateCallbackDone.catch(() => undefined);
          }
        },
      }),
    ),
    provideHttpClient(withInterceptors([ssrApiUrlInterceptor])),
    provideApiConfiguration(environment.apiUrl),
    provideClientHydration(),
    provideAppInitializer(applyChartTheme),
    provideCharts(withDefaultRegisterables()),
    { provide: MatPaginatorIntl, useClass: SlovakPaginatorIntl },
    { provide: LOCALE_ID, useValue: 'sk' },
  ],
};

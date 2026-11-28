import { Routes } from '@angular/router';

export const ORGANIZATION_ROUTES: Routes = [
  {
    path: '',
    loadComponent: () => import('./list/organizations').then((m) => m.Organizations),
  },
  {
    path: ':id',
    loadComponent: () =>
      import('./detail/organization-detail.component').then((m) => m.OrganizationDetailComponent),
    children: [
      { path: '', pathMatch: 'full', redirectTo: 'prehlad' },
      {
        path: 'prehlad',
        loadComponent: () =>
          import('./tabs/organization-summary.component/organization-summary.component').then(
            (m) => m.OrganizationSummaryComponent,
          ),
      },
      {
        path: 'obstaravania',
        loadComponent: () =>
          import('./tabs/organization-procedures.component/organization-procedures.component').then(
            (m) => m.OrganizationProceduresComponent,
          ),
      },
      {
        path: 'vyhrate-zakazky',
        loadComponent: () =>
          import('./tabs//organization-won-lots.component/organization-won-lots.component').then(
            (m) => m.OrganizationWonLotsComponent,
          ),
      },
      {
        path: 'ponuky',
        loadComponent: () =>
          import('./tabs/organization-tenders.component/organization-tenders.component').then(
            (m) => m.OrganizationTendersComponent,
          ),
      },
      {
        path: 'zmluvy',
        loadComponent: () =>
          import('./tabs/organization-contracts.component/organization-contracts.component').then(
            (m) => m.OrganizationContractsComponent,
          ),
      },
      {
        path: 'vyvoj',
        loadComponent: () =>
          import('./tabs/organization-timeline.component/organization-timeline.component').then(
            (m) => m.OrganizationTimelineComponent,
          ),
      },
    ],
  },
];

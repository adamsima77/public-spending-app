import { Routes } from '@angular/router';

export const ORGANIZATION_ROUTES: Routes = [
  {
    path: '',
    loadComponent: () => import('./list/organizations').then((m) => m.Organizations),
  },
  {
    path: ':id',
    loadComponent: () => import('./detail/organization-detail').then((m) => m.OrganizationDetail),
    children: [
      { path: '', pathMatch: 'full', redirectTo: 'prehlad' },
      {
        path: 'prehlad',
        loadComponent: () =>
          import('./tabs/organization-summary/organization-summary').then(
            (m) => m.OrganizationSummary,
          ),
      },
      {
        path: 'obstaravania',
        loadComponent: () =>
          import('./tabs/organization-procedures/organization-procedures').then(
            (m) => m.OrganizationProcedures,
          ),
      },
      {
        path: 'vyhrate-zakazky',
        loadComponent: () =>
          import('./tabs/organization-won-lots/organization-won-lots').then(
            (m) => m.OrganizationWonLots,
          ),
      },
      {
        path: 'ponuky',
        loadComponent: () =>
          import('./tabs/organization-tenders/organization-tenders').then(
            (m) => m.OrganizationTenders,
          ),
      },
      {
        path: 'zmluvy',
        loadComponent: () =>
          import('./tabs/organization-contracts/organization-contracts').then(
            (m) => m.OrganizationContracts,
          ),
      },
      {
        path: 'vyvoj',
        loadComponent: () =>
          import('./tabs/organization-timeline/organization-timeline').then(
            (m) => m.OrganizationTimeline,
          ),
      },
    ],
  },
];

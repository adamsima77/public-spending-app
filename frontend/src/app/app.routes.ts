import { Routes } from '@angular/router';
import { Default } from './layouts/default/default';

export const routes: Routes = [
  {
    path: '',
    component: Default,
    children: [
      {
        path: '',
        loadComponent: () => import('./pages/home/home').then((m) => m.Home),
      },
      {
        path: 'kontakt',
        loadComponent: () => import('./pages/contact/contact').then((m) => m.Contact),
      },
      {
        path: 'o-projekte',
        loadComponent: () =>
          import('./pages/about-project/about-project').then((m) => m.AboutProject),
      },
      {
        path: 'oznamenia',
        loadComponent: () => import('./pages/notices/list/notices').then((m) => m.Notices),
      },
      {
        path: 'organizacie',
        loadChildren: () =>
          import('./pages/organizations/organization.routes').then((m) => m.ORGANIZATION_ROUTES),
      },
      {
        path: 'vizualizacie',
        loadComponent: () =>
          import('./pages/visualizations/visualizations').then((m) => m.Visualizations),
      },
      {
        path: 'zmluvy',
        loadComponent: () =>
          import('./pages/settled-contracts/list/settled-contracts').then(
            (m) => m.SettledContracts,
          ),
      },
      {
        path: 'oznamenia/:id',
        loadComponent: () =>
          import('./pages/notices/detail/notice-detail').then((m) => m.NoticeDetail),
      },
      {
        path: 'zmluvy/:id',
        loadComponent: () =>
          import('./pages/settled-contracts/detail/contract-detail').then((m) => m.ContractDetail),
      },
      {
        path: 'casti-zakazky/:id',
        loadComponent: () => import('./pages/lots/lot-detail/lot-detail').then((m) => m.LotDetail),
      },
      {
        path: 'ponuky/:id',
        loadComponent: () =>
          import('./pages/tenders/tender-detail/tender-detail').then((m) => m.TenderDetail),
      },
      {
        path: '**',
        loadComponent: () => import('./pages/not-found/not-found').then((m) => m.NotFound),
      },
    ],
  },
];

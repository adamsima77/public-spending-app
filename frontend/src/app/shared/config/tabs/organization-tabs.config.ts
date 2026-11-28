import { PageTab } from '@shared/config/tabs/models/page-tab.model';

export const ORGANIZATION_TABS_CONFIG: PageTab[] = [
  { label: 'Prehľad', path: 'prehlad', exact: true },
  { label: 'Obstarávania', path: 'obstaravania' },
  { label: 'Vyhraté zákazky', path: 'vyhrate-zakazky' },
  { label: 'Ponuky', path: 'ponuky' },
  { label: 'Zmluvy', path: 'zmluvy' },
  { label: 'Vývoj v čase', path: 'vyvoj' },
];

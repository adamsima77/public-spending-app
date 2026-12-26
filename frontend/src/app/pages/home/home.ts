import { Component } from '@angular/core';
import { HeroBanner } from '@shared/ui/hero-banner/hero-banner';
import { HomeSearch } from '@components/ui/home-search/home-search';
import { LatestNotices } from '@components/ui/latest-notices/latest-notices';
import { LatestContracts } from '@components/ui/latest-contracts/latest-contracts';
import { HomeAnalytics } from '@components/ui/home-analytics/home-analytics';
import { MatCardModule } from '@angular/material/card';
import { MatDivider } from '@angular/material/divider';
import { HomeMethodology } from '@components/ui/home-methodology/home-methodology';
import { HomeContact } from '@components/ui/home-contact/home-contact';

@Component({
  imports: [
    HeroBanner,
    HomeSearch,
    LatestNotices,
    LatestContracts,
    HomeAnalytics,
    MatCardModule,
    MatDivider,
    HomeMethodology,
    HomeContact,
  ],
  selector: 'app-home',
  styleUrl: './home.scss',
  templateUrl: './home.html',
})
export class Home {}

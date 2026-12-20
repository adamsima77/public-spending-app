import { Component } from '@angular/core';
import { HeroBanner } from '@shared/ui/hero-banner/hero-banner';
import { HomeSearch } from '@components/ui/home-search/home-search';
import { LatestNotices } from '@components/ui/latest-notices/latest-notices';
import { LatestContracts } from '@components/ui/latest-contracts/latest-contracts';

@Component({
  imports: [HeroBanner, HomeSearch, LatestNotices, LatestContracts],
  selector: 'app-home',
  styleUrl: './home.scss',
  templateUrl: './home.html',
})
export class Home {}

import { Component, input } from '@angular/core';

@Component({
  selector: 'app-hero-banner',
  styleUrl: './hero-banner.scss',
  templateUrl: './hero-banner.html',
})
export class HeroBanner {
  readonly title = input.required<string>();
  readonly subtitle = input<string>();
}

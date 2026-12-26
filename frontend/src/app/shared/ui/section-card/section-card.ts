import { Component, input } from '@angular/core';
import { RouterLink } from '@angular/router';

@Component({
  imports: [RouterLink],
  selector: 'app-section-card',
  styleUrl: './section-card.scss',
  templateUrl: './section-card.html',
})
export class SectionCard {
  readonly title = input.required<string>();
  readonly subtitle = input<string>();
  readonly link = input.required<string>();
  readonly linkLabel = input('Zobraziť všetky');
}

import { ChangeDetectionStrategy, Component, input } from '@angular/core';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  selector: 'app-detail-section',
  styleUrl: './detail-section.scss',
  templateUrl: './detail-section.html',
})
export class DetailSection {
  readonly title = input.required<string>();
}

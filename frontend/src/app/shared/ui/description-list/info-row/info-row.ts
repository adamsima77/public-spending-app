import { ChangeDetectionStrategy, Component, input } from '@angular/core';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  selector: 'app-info-row',
  styleUrl: './info-row.scss',
  templateUrl: './info-row.html',
})
export class InfoRow {
  readonly label = input.required<string>();
}

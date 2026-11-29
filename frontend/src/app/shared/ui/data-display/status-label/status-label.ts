import { booleanAttribute, ChangeDetectionStrategy, Component, input } from '@angular/core';

export type StatusLabelTone = 'primary' | 'secondary' | 'neutral' | 'success';

@Component({
  selector: 'app-status-label',
  standalone: true,
  templateUrl: './status-label.html',
  styleUrl: './status-label.scss',
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class StatusLabel {
  readonly tone = input<StatusLabelTone>('primary');
  readonly multiline = input(false, { transform: booleanAttribute });
}

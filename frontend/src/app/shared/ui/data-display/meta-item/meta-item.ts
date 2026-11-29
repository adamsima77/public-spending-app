import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { MatIconModule } from '@angular/material/icon';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [MatIconModule],
  selector: 'app-meta-item',
  styleUrl: './meta-item.scss',
  templateUrl: './meta-item.html',
})
export class MetaItem {
  readonly icon = input<string>();
}

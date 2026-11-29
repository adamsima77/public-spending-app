import { ChangeDetectionStrategy, Component } from '@angular/core';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  selector: 'app-sub-item',
  styleUrl: './sub-item.scss',
  templateUrl: './sub-item.html',
})
export class SubItem {}

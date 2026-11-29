import { ChangeDetectionStrategy, Component } from '@angular/core';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  host: { role: 'list' },
  selector: 'app-sub-list',
  styleUrl: './sub-list.scss',
  templateUrl: './sub-list.html',
})
export class SubList {}

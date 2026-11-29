import { ChangeDetectionStrategy, Component } from '@angular/core';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  selector: 'app-info-list',
  styleUrl: './info-list.scss',
  templateUrl: './info-list.html',
})
export class InfoList {}

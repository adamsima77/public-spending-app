import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { MatCard, MatCardContent } from '@angular/material/card';
import { PageHeaderData } from '@shared/ui/layout/page-header/models/page-header.model';
import { PageHeader } from '@shared/ui/layout/page-header/page-header';

@Component({
  selector: 'app-page-card-shell',
  standalone: true,
  imports: [MatCard, MatCardContent, PageHeader],
  templateUrl: './page-card-shell.html',
  styleUrl: './page-card-shell.scss',
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class PageCardShell {
  readonly headerData = input.required<PageHeaderData>();
}

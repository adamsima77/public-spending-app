import { Component, input, signal } from '@angular/core';
import { RouterLink, RouterLinkActive } from '@angular/router';
import { MatCardModule } from '@angular/material/card';
import { MatDividerModule } from '@angular/material/divider';
import { MatTabsModule } from '@angular/material/tabs';
import { PageTab } from '@shared/config/tabs/models/page-tab.model';

@Component({
  imports: [MatCardModule, MatDividerModule, MatTabsModule, RouterLink, RouterLinkActive],
  selector: 'app-content-card-shell',
  styleUrl: './content-card-shell.scss',
  templateUrl: './content-card-shell.html',
})
export class ContentCardShell {
  readonly title = input<string>();
  maxWidth = input<string>('900px');
  tabs = input<PageTab[]>();
  isTitleExpanded = signal(false);
}

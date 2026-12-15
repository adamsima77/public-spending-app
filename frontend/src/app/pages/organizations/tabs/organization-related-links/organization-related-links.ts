import { ChangeDetectionStrategy, Component } from '@angular/core';
import { MatIconModule } from '@angular/material/icon';
import { RouterLink } from '@angular/router';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [MatIconModule, RouterLink],
  selector: 'app-organization-related-links',
  styleUrl: './organization-related-links.scss',
  templateUrl: './organization-related-links.html',
})
export class OrganizationRelatedLinks {}

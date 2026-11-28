import { Component, inject } from '@angular/core';
import { ContentCardShell } from '@shared/ui/wrappers/content-card-shell/content-card-shell';
import { ORGANIZATION_TABS_CONFIG } from '@shared/config/tabs/organization-tabs.config';
import { RouterOutlet } from '@angular/router';
import { OrganizationDetailFacade } from '@shared/facades/organizations/detail-facade/organization-detail-facade';

@Component({
  imports: [ContentCardShell, RouterOutlet],
  providers: [OrganizationDetailFacade],
  selector: 'app-organization-detail.component',
  styleUrl: './organization-detail.component.scss',
  templateUrl: './organization-detail.component.html',
})
export class OrganizationDetailComponent {
  protected readonly facade = inject(OrganizationDetailFacade);
  protected readonly tabs = ORGANIZATION_TABS_CONFIG;
  protected readonly maxWidth = '1200px';
}

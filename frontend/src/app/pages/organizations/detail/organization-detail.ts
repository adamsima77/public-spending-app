import { Component, inject } from '@angular/core';
import { ContentCardShell } from '@shared/ui/wrappers/content-card-shell/content-card-shell';
import { ORGANIZATION_TABS_CONFIG } from '@shared/config/tabs/organization-tabs.config';
import { RouterOutlet } from '@angular/router';
import { OrganizationSummaryFacade } from '@shared/facades/organizations/organization-detail/organization-summary-facade/organization-summary-facade';
import { OrganizationDetailStore } from '@shared/facades/organizations/organization-detail/organization-detail-store';
import { OrganizationProceduresFacade } from '@shared/facades/organizations/organization-detail/organization-procedure-facade/organization-procedures-facade';
import { OrganizationWonLotsFacade } from '@shared/facades/organizations/organization-detail/organization-won-lots-facade/organization-won-lots-facade';
import { OrganizationTendersFacade } from '@shared/facades/organizations/organization-detail/organization-tenders-facade/organization-tenders-facade';
import { OrganizationContractsFacade } from '@shared/facades/organizations/organization-detail/organization-contracts-facade/organization-contracts-facade';
import { OrganizationTimelineFacade } from '@shared/facades/organizations/organization-detail/organization-timeline-facade/organization-timeline-facade';

@Component({
  imports: [ContentCardShell, RouterOutlet],
  providers: [
    OrganizationDetailStore,
    OrganizationSummaryFacade,
    OrganizationProceduresFacade,
    OrganizationWonLotsFacade,
    OrganizationTendersFacade,
    OrganizationContractsFacade,
    OrganizationTimelineFacade,
  ],
  selector: 'app-organization-detail',
  styleUrl: './organization-detail.scss',
  templateUrl: './organization-detail.html',
})
export class OrganizationDetail {
  protected readonly facade = inject(OrganizationSummaryFacade);
  protected readonly tabs = ORGANIZATION_TABS_CONFIG;
  protected readonly maxWidth = '1200px';
}

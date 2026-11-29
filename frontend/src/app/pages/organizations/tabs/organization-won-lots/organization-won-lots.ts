import { Component, inject } from '@angular/core';
import { OrganizationWonLotsFacade } from '@shared/facades/organizations/organization-detail/organization-won-lots-facade/organization-won-lots-facade';

@Component({
  imports: [],
  selector: 'app-organization-won-lots',
  styleUrl: './organization-won-lots.scss',
  templateUrl: './organization-won-lots.html',
})
export class OrganizationWonLots {
  protected readonly facade = inject(OrganizationWonLotsFacade);
}

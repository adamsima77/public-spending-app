import { Component, inject } from '@angular/core';
import { OrganizationTendersFacade } from '@shared/facades/organizations/organization-detail/organization-tenders-facade/organization-tenders-facade';

@Component({
  imports: [],
  selector: 'app-organization-tenders',
  styleUrl: './organization-tenders.scss',
  templateUrl: './organization-tenders.html',
})
export class OrganizationTenders {
  protected readonly facade = inject(OrganizationTendersFacade);
}

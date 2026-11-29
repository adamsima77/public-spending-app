import { Component, inject } from '@angular/core';
import { OrganizationContractsFacade } from '@shared/facades/organizations/organization-detail/organization-contracts-facade/organization-contracts-facade';

@Component({
  imports: [],
  selector: 'app-organization-contracts',
  styleUrl: './organization-contracts.scss',
  templateUrl: './organization-contract.html',
})
export class OrganizationContracts {
  protected readonly facade = inject(OrganizationContractsFacade);
}

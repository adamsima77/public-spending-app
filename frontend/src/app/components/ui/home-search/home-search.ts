import { Component, inject } from '@angular/core';
import { FormControl, ReactiveFormsModule } from '@angular/forms';
import {
  MatAutocompleteModule,
  MatAutocompleteSelectedEvent,
} from '@angular/material/autocomplete';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import {
  OrganizationSearchFacade,
  OrganizationSearchValue,
} from '@shared/facades/organizations/organization-search-facade/organization-search-facade';
import { Organization } from '@shared/models/organizations.model';

@Component({
  selector: 'app-home-search',
  imports: [
    ReactiveFormsModule,
    MatAutocompleteModule,
    MatButtonModule,
    MatFormFieldModule,
    MatInputModule,
  ],
  styleUrl: './home-search.scss',
  templateUrl: './home-search.html',
})
export class HomeSearch {
  private readonly facade = inject(OrganizationSearchFacade);

  protected readonly control = new FormControl<OrganizationSearchValue>('', {
    nonNullable: true,
  });

  protected readonly suggestions = this.facade.connectSuggestions(this.control);
  protected readonly displayWith = this.facade.displayWith;

  protected onSelected(event: MatAutocompleteSelectedEvent): void {
    this.facade.openOrganization(event.option.value as Organization);
  }

  protected search(event: Event): void {
    event.preventDefault();
    this.facade.openList(this.control.value);
  }
}

import { computed, inject, Service, Signal } from '@angular/core';
import { rxResource, toSignal } from '@angular/core/rxjs-interop';
import { FormControl } from '@angular/forms';
import { Router } from '@angular/router';
import { debounceTime, distinctUntilChanged, map } from 'rxjs';
import { OrganizationFacade } from '@shared/facades/organizations/list-facade/organization-facade';
import { Organization } from '@shared/models/organizations.model';
import { organizationDetailLink } from '@shared/utils/detail-links';

export type OrganizationSearchValue = string | Organization;

const MIN_CHARS = 2;
const SUGGESTIONS_LIMIT = 5;
const DEBOUNCE_MS = 250;

@Service()
export class OrganizationSearchFacade {
  private readonly router = inject(Router);
  private readonly organizationFacade = inject(OrganizationFacade);

  public readonly displayWith = (value: OrganizationSearchValue | null): string =>
    typeof value === 'string' ? value : (value?.name ?? '');

  public connectSuggestions(control: FormControl<OrganizationSearchValue>): {
    options: Signal<Organization[]>;
    loading: Signal<boolean>;
    error: Signal<boolean>;
    searched: Signal<boolean>;
  } {
    const query = toSignal(
      control.valueChanges.pipe(
        map((value) => this.toQuery(value)),
        debounceTime(DEBOUNCE_MS),
        distinctUntilChanged(),
      ),
      { initialValue: '' },
    );

    const searched = computed(() => query().length >= MIN_CHARS);

    const suggestions = rxResource({
      params: () => (searched() ? query() : undefined),
      stream: ({ params }) =>
        this.organizationFacade
          .getAllOrganizations({ search: params, page: 1, per_page: SUGGESTIONS_LIMIT })
          .pipe(map(({ data }) => data)),
    });

    return {
      options: computed(() => (suggestions.hasValue() ? suggestions.value() : [])),
      loading: suggestions.isLoading,
      error: computed(() => suggestions.error() !== undefined),
      searched,
    };
  }

  public openOrganization(organization: Organization): void {
    void this.router.navigate(organizationDetailLink(organization));
  }

  public openList(value: OrganizationSearchValue): void {
    const search = this.toQuery(value);

    void this.router.navigate(['/organizacie'], { queryParams: search ? { search } : {} });
  }

  private toQuery(value: OrganizationSearchValue): string {
    return typeof value === 'string' ? value.trim() : '';
  }
}

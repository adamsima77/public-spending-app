import { effect, inject, linkedSignal, Service, signal } from '@angular/core';
import { rxResource } from '@angular/core/rxjs-interop';
import { PageEvent } from '@angular/material/paginator';
import { OrganizationDetailService } from '@generated';
import { OrganizationDetailStore } from '@shared/facades/organizations/organization-detail/organization-detail-store';
import { PageSize, toPageSize } from '@shared/config/tables/models/paginated.model';
import { Observable } from 'rxjs';

type ProceduresPage =
  ReturnType<OrganizationDetailService['organizationDetailProcedures']> extends Observable<infer T>
    ? T
    : never;

interface ProceduresSource {
  org: string;
  value: ProceduresPage | undefined;
}

@Service()
export class OrganizationProceduresFacade {
  private readonly api = inject(OrganizationDetailService);
  private readonly store = inject(OrganizationDetailStore);

  constructor() {
    effect(() => {
      const err = this.proceduresResource.error();

      if (err) {
        console.error('procedures error', err);
      }
    });
  }

  readonly perPageProcedures = signal<PageSize>(25);
  readonly pageProcedures = linkedSignal({
    source: () => ({ id: this.store.organizationId(), perPage: this.perPageProcedures() }),
    computation: () => 1,
  });

  private readonly proceduresResource = rxResource({
    params: () => {
      const organization = this.store.organizationId();

      return organization
        ? {
            organization,
            page: this.pageProcedures(),
            per_page: this.perPageProcedures(),
            role: 'buyer' as const,
          }
        : undefined;
    },
    stream: ({ params }) =>
      this.store.get(
        params.organization,
        `procedures:${params.role}:${params.page.toString()}:${params.per_page.toString()}`,
        () => this.api.organizationDetailProcedures(params),
      ),
  });

  readonly procedures = linkedSignal<ProceduresSource, ProceduresPage | undefined>({
    source: () => ({
      org: this.store.organizationId(),
      value: this.proceduresResource.hasValue() ? this.proceduresResource.value() : undefined,
    }),
    computation: (current, previous) =>
      current.value ?? (previous?.source.org === current.org ? previous.value : undefined),
  });

  readonly isLoadingProcedures = this.proceduresResource.isLoading;
  readonly errorProcedures = this.proceduresResource.error;

  readonly onPageChange = (event: PageEvent): void => {
    if (event.pageSize !== this.perPageProcedures()) {
      this.perPageProcedures.set(toPageSize(event.pageSize, this.perPageProcedures()));

      return;
    }
    this.pageProcedures.set(event.pageIndex + 1);
  };

  readonly reloadProcedures = (): void => {
    this.store.invalidate('procedures:');
    this.proceduresResource.reload();
  };
}

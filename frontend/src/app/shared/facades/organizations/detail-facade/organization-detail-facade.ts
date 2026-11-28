import { inject, Service, signal, computed, effect } from '@angular/core';
import { rxResource, toSignal } from '@angular/core/rxjs-interop';
import { ActivatedRoute, NavigationEnd, Router } from '@angular/router';
import { OrganizationDetailService } from '@generated';
import { filter, map } from 'rxjs';

const ORGANIZATION_TABS = [
  'prehlad',
  'obstaravania',
  'vyhrate-zakazky',
  'ponuky',
  'zmluvy',
  'vyvoj',
] as const;

type OrganizationTab = (typeof ORGANIZATION_TABS)[number];
type ContractsRole = 'buyer' | 'supplier';

@Service()
export class OrganizationDetailFacade {
  private readonly api = inject(OrganizationDetailService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  readonly organizationId = toSignal(this.route.paramMap.pipe(map((p) => Number(p.get('id')))), {
    requireSync: true,
  });

  isOrganizationTab = (value: string | undefined): value is OrganizationTab =>
    value !== undefined && (ORGANIZATION_TABS as readonly string[]).includes(value);

  private readonly activeTab = toSignal(
    this.router.events.pipe(
      filter((e): e is NavigationEnd => e instanceof NavigationEnd),
      map(() => this.getActiveTab()),
    ),
    { initialValue: undefined },
  );

  private getActiveTab(): OrganizationTab | undefined {
    let snapshot = this.router.routerState.snapshot.root;

    while (snapshot.firstChild) {
      snapshot = snapshot.firstChild;
    }

    const path = snapshot.routeConfig?.path;

    return this.isOrganizationTab(path) ? path : undefined;
  }

  private readonly visited = signal<ReadonlySet<OrganizationTab>>(new Set());

  private readonly trackVisitedTabs = effect(() => {
    const tab = this.activeTab();

    if (tab && !this.visited().has(tab)) {
      this.visited.update((visited) => new Set(visited).add(tab));
    }
  });

  private idFor(tab: OrganizationTab): number | undefined {
    return this.visited().has(tab) || this.activeTab() === tab ? this.organizationId() : undefined;
  }

  private readonly summaryResource = rxResource({
    params: () => ({ organization: this.organizationId() }),
    stream: ({ params }) => this.api.organizationDetailSummary(params),
  });

  readonly summary = this.summaryResource.value;
  readonly isLoadingSummary = this.summaryResource.isLoading;
  readonly errorSummary = this.summaryResource.error;
  readonly title = computed(() => this.summary()?.data.organization.name ?? '');

  readonly perPageProcedures = signal(25);
  private readonly proceduresResource = rxResource({
    params: () => {
      const organization = this.idFor('obstaravania');

      return organization ? { organization, per_page: this.perPageProcedures() } : undefined;
    },
    stream: ({ params }) => this.api.organizationDetailProcedures(params),
  });

  readonly procedures = this.proceduresResource.value;
  readonly isLoadingProcedures = this.proceduresResource.isLoading;
  readonly errorProcedures = this.proceduresResource.error;

  readonly perPageWonLots = signal(25);
  private readonly wonLotsResource = rxResource({
    params: () => {
      const organization = this.idFor('vyhrate-zakazky');

      return organization ? { organization, per_page: this.perPageWonLots() } : undefined;
    },
    stream: ({ params }) => this.api.organizationDetailWonLots(params),
  });

  readonly wonLots = this.wonLotsResource.value;
  readonly isLoadingWonLots = this.wonLotsResource.isLoading;
  readonly errorWonLots = this.wonLotsResource.error;

  readonly perPageTenders = signal(25);
  private readonly tendersResource = rxResource({
    params: () => {
      const organization = this.idFor('ponuky');

      return organization ? { organization, per_page: this.perPageTenders() } : undefined;
    },
    stream: ({ params }) => this.api.organizationDetailTenders(params),
  });

  readonly tenders = this.tendersResource.value;
  readonly isLoadingTenders = this.tendersResource.isLoading;
  readonly errorTenders = this.tendersResource.error;

  readonly perPageContracts = signal(25);
  readonly contractsRole = signal<ContractsRole>('buyer');
  private readonly contractsResource = rxResource({
    params: () => {
      const organization = this.idFor('zmluvy');

      return organization
        ? { organization, per_page: this.perPageContracts(), role: this.contractsRole() }
        : undefined;
    },
    stream: ({ params }) => this.api.organizationDetailContracts(params),
  });

  readonly contracts = this.contractsResource.value;
  readonly isLoadingContracts = this.contractsResource.isLoading;
  readonly errorContracts = this.contractsResource.error;

  private readonly timelineResource = rxResource({
    params: () => {
      const organization = this.idFor('vyvoj');

      return organization ? { organization } : undefined;
    },
    stream: ({ params }) => this.api.organizationDetailTimeline(params),
  });

  readonly timeline = this.timelineResource.value;
  readonly isLoadingTimeline = this.timelineResource.isLoading;
  readonly errorTimeline = this.timelineResource.error;
}

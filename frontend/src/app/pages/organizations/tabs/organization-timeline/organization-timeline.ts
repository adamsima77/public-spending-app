import { Component, inject } from '@angular/core';
import { OrganizationTimelineFacade } from '@shared/facades/organizations/organization-detail/organization-timeline-facade/organization-timeline-facade';

@Component({
  imports: [],
  selector: 'app-organization-timeline',
  styleUrl: './organization-timeline.scss',
  templateUrl: './organization-timeline.html',
})
export class OrganizationTimeline {
  protected readonly facade = inject(OrganizationTimelineFacade);
}

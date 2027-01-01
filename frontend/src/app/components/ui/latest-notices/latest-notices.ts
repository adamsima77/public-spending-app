import { Component, inject } from '@angular/core';
import { rxResource } from '@angular/core/rxjs-interop';
import { RouterLink } from '@angular/router';
import { SectionCard } from '@shared/ui/section-card/section-card';
import { NoticeFacade } from '@shared/facades/notices/notice-facade';
import { noticeDetailLink } from '@shared/utils/detail-links';

@Component({
  imports: [RouterLink, SectionCard],
  selector: 'app-latest-notices',
  styleUrl: './latest-notices.scss',
  templateUrl: './latest-notices.html',
})
export class LatestNotices {
  private readonly facade = inject(NoticeFacade);
  protected readonly noticeLink = noticeDetailLink;

  protected readonly notices = rxResource({
    stream: () =>
      this.facade.getAllNotices({
        page: 1,
        per_page: 5,
        sort: 'published_at',
        direction: 'desc',
        is_latest: true,
      }),
  });
}

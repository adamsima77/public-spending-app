import { Component, computed, inject, input, output } from '@angular/core';
import { PageEvent } from '@angular/material/paginator';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatPaginatorModule } from '@angular/material/paginator';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatTableModule } from '@angular/material/table';
import { TableColumn } from '@shared/config/tables/models/table-column.model';
import { PageMeta } from '@shared/config/tables/models/paginated.model';
import { ElementRef } from '@angular/core';
import { MatSortModule, Sort } from '@angular/material/sort';
import { RouterLink } from '@angular/router';
import { MatIconModule } from '@angular/material/icon';
import { ProgressBar } from '@shared/ui/loaders/progress-bar/progress-bar';
import { ViewportScroller } from '@angular/common';
import { RowAction } from '@shared/models/row-action.model';
import { NgTemplateOutlet } from '@angular/common';
import { MatTooltipModule } from '@angular/material/tooltip';

@Component({
  imports: [
    ProgressBar,
    MatButtonModule,
    MatCardModule,
    RouterLink,
    MatPaginatorModule,
    MatProgressBarModule,
    MatTableModule,
    MatSortModule,
    MatIconModule,
    NgTemplateOutlet,
    MatTooltipModule,
  ],
  selector: 'app-data-table',
  styleUrl: './data-table.scss',
  templateUrl: './data-table.html',
})
export class DataTable<T> {
  readonly columns = input.required<TableColumn<T>[]>();
  readonly rows = input.required<T[]>();
  readonly loading = input(false);
  readonly error = input(false);
  readonly reload = input.required<() => boolean>();
  readonly rowKey = input<(row: T) => string | number>();
  protected readonly trackRow = (index: number, row: T): string | number =>
    this.rowKey()?.(row) ?? index;

  readonly actions = input<RowAction<T>[]>([]);

  protected readonly minTableHeight = computed(() => 44 + (this.meta()?.perPage ?? 10) * 56);

  readonly meta = input<PageMeta>();
  readonly pageChange = output<PageEvent>();
  readonly rowLink = input<(row: T) => string | unknown[]>();

  protected readonly displayedColumns = computed(() => {
    const keys = this.columns().map((c) => c.key);

    return this.actions().length ? [...keys, 'actions'] : keys;
  });

  readonly pageSizeOptions = input([10, 25, 50, 100]);

  private readonly viewportScroller = inject(ViewportScroller);
  private readonly host = inject<ElementRef<HTMLElement>>(ElementRef);

  protected onPage(event: PageEvent): void {
    this.pageChange.emit(event);
    this.viewportScroller.scrollToPosition([0, 350], { behavior: 'smooth' });
  }

  readonly sort = input<Sort>();
  readonly sortChange = output<Sort>();
}

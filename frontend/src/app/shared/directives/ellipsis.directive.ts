import { AfterViewInit, Directive, ElementRef, OnDestroy, Renderer2, inject } from '@angular/core';
import { MatTooltip } from '@angular/material/tooltip';

const DEFAULT_MAX_WIDTH = 200;

@Directive({
  selector: '[appEllipsis]',
  standalone: true,
  hostDirectives: [{ directive: MatTooltip, inputs: ['matTooltip'] }],
  host: {
    class: 'app-ellipsis-target',
  },
})
export class EllipsisDirective implements AfterViewInit, OnDestroy {
  private readonly element = inject<ElementRef<HTMLElement>>(ElementRef).nativeElement;
  private readonly renderer = inject(Renderer2);
  private readonly tooltip = inject(MatTooltip);
  private readonly resizeObserver =
    typeof ResizeObserver === 'undefined' ? null : new ResizeObserver(() => this.update());

  private isTruncated: boolean | null = null;

  ngAfterViewInit(): void {
    this.resizeObserver?.observe(this.element);

    if (this.element.parentElement) {
      this.resizeObserver?.observe(this.element.parentElement);
    }

    this.update();
  }

  ngOnDestroy(): void {
    this.resizeObserver?.disconnect();
  }

  private update(): void {
    const availableWidth = this.element.parentElement?.clientWidth ?? DEFAULT_MAX_WIDTH;
    const maxWidth = Math.min(DEFAULT_MAX_WIDTH, availableWidth);
    const shouldTruncate = this.element.scrollWidth > maxWidth;

    if (shouldTruncate === this.isTruncated) {
      return;
    }

    this.isTruncated = shouldTruncate;

    if (shouldTruncate) {
      this.renderer.addClass(this.element, 'app-ellipsis');
      this.renderer.setStyle(
        this.element,
        'max-width',
        `min(100%, ${DEFAULT_MAX_WIDTH.toString()}px)`,
      );
    } else {
      this.renderer.removeClass(this.element, 'app-ellipsis');
      this.renderer.removeStyle(this.element, 'max-width');
    }
    this.tooltip.disabled = !shouldTruncate;
  }
}

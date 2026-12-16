import {
  Component,
  DestroyRef,
  ElementRef,
  afterNextRender,
  afterRenderEffect,
  computed,
  inject,
  input,
  signal,
  untracked,
  viewChild,
  viewChildren,
} from '@angular/core';
import { NavigationService } from '@shared/services/navigation-service/navigation.service';
import { NavConfig } from '@shared/config/nav-config';
import { LucideMenu, LucideLandmark } from '@lucide/angular';
import { RouterLink } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { IndicatorStyle } from './navbar.model';
import { Logo } from '@shared/ui/logo/logo';

@Component({
  imports: [LucideMenu, LucideLandmark, RouterLink, MatButtonModule, Logo],
  selector: 'app-navbar',
  styleUrl: './navbar.scss',
  templateUrl: './navbar.html',
})
export class Navbar {
  navigationConfig = input<NavConfig[]>();
  linksElement = viewChild<ElementRef<HTMLElement>>('links');
  linkElements = viewChildren<ElementRef<HTMLAnchorElement>>('navLink');
  navigationService = inject(NavigationService);
  indicatorStyle = signal<IndicatorStyle | null>(null);
  private readonly destroyRef = inject(DestroyRef);

  protected readonly activeIndex = computed(() =>
    (this.navigationConfig() ?? []).findIndex((item) => this.navigationService.isActive(item.path)),
  );

  constructor() {
    afterRenderEffect(() => {
      this.activeIndex();
      this.linkElements();

      untracked(() => this.updateIndicatorPosition());
    });

    afterNextRender(() => {
      const links = this.linksElement()?.nativeElement;

      if (!links) {
        return;
      }

      const observer = new ResizeObserver(() => this.updateIndicatorPosition());

      observer.observe(links);
      this.destroyRef.onDestroy(() => observer.disconnect());
    });
  }

  changeSidebarState(): void {
    this.navigationService.toggle();
  }

  private updateIndicatorPosition(): void {
    const index = this.activeIndex();
    const el = index >= 0 ? this.linkElements()[index]?.nativeElement : undefined;
    const navigation = this.linksElement()?.nativeElement.parentElement;

    const nextIndicatorStyle =
      el && navigation && el.offsetWidth > 0
        ? {
            left: `${String(el.getBoundingClientRect().left - navigation.getBoundingClientRect().left)}px`,
            width: `${String(el.offsetWidth)}px`,
          }
        : null;

    const previousIndicatorStyle = this.indicatorStyle();
    const unchanged =
      previousIndicatorStyle?.left === nextIndicatorStyle?.left &&
      previousIndicatorStyle?.width === nextIndicatorStyle?.width;

    if (!unchanged) {
      this.indicatorStyle.set(nextIndicatorStyle);
    }
  }
}

import {
  Component,
  DestroyRef,
  ElementRef,
  afterNextRender,
  inject,
  input,
  output,
  viewChild,
} from '@angular/core';
import {
  loadTurnstile,
  TurnstileApi,
} from '@shared/ui/turnstile/turnstile-loader/turnstile-loader';

@Component({
  selector: 'app-turnstile',
  styleUrl: './turnstile.scss',
  templateUrl: './turnstile.html',
})
export class Turnstile {
  readonly siteKey = input.required<string>();
  readonly theme = input<'light' | 'dark' | 'auto'>('dark');
  readonly tokenChange = output<string | null>();
  readonly failed = output();

  private readonly host = viewChild.required<ElementRef<HTMLElement>>('host');
  private api?: TurnstileApi;
  private widgetId?: string;
  private destroyed = false;

  constructor() {
    afterNextRender(() => void this.render());

    inject(DestroyRef).onDestroy(() => {
      this.destroyed = true;

      if (this.widgetId) {
        this.api?.remove(this.widgetId);
      }
    });
  }

  reset(): void {
    if (!this.widgetId) {
      return;
    }

    this.api?.reset(this.widgetId);
    this.tokenChange.emit(null);
  }

  private async render(): Promise<void> {
    try {
      this.api = await loadTurnstile();
    } catch {
      if (!this.destroyed) {
        this.failed.emit();
      }

      return;
    }

    if (this.destroyed) {
      return;
    }

    /* eslint-disable @typescript-eslint/naming-convention -- názvy určuje Turnstile API */
    this.widgetId = this.api.render(this.host().nativeElement, {
      sitekey: this.siteKey(),
      theme: this.theme(),
      language: 'sk',
      size: 'flexible',
      callback: (token: string) => this.tokenChange.emit(token),
      'expired-callback': () => this.tokenChange.emit(null),
      'error-callback': () => {
        this.tokenChange.emit(null);
        this.failed.emit();
      },
    });
    /* eslint-enable @typescript-eslint/naming-convention */
  }
}

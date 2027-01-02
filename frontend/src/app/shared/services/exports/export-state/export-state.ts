import { isPlatformBrowser } from '@angular/common';
import { inject, PLATFORM_ID, Service, signal } from '@angular/core';

@Service()
export class ExportState {
  private readonly STORAGE_KEY = 'exportPollingIds';
  private readonly isBrowser = isPlatformBrowser(inject(PLATFORM_ID));

  private readonly ids = signal<string[]>(this.load());
  readonly pollingIds = this.ids.asReadonly();

  add(id: string): void {
    if (this.ids().includes(id)) {
      return;
    }
    this.save([...this.ids(), id]);
  }

  remove(id: string): void {
    this.save(this.ids().filter((x) => x !== id));
  }

  private save(ids: string[]): void {
    this.ids.set(ids);

    if (this.isBrowser) {
      localStorage.setItem(this.STORAGE_KEY, JSON.stringify(ids));
    }
  }

  private load(): string[] {
    if (!this.isBrowser) {
      return [];
    }

    try {
      const parsed: unknown = JSON.parse(localStorage.getItem(this.STORAGE_KEY) ?? '[]');

      return Array.isArray(parsed) ? parsed.filter((x): x is string => typeof x === 'string') : [];
    } catch {
      return [];
    }
  }
}

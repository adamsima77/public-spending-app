import { inject, Service } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { ActivatedRoute } from '@angular/router';
import { map, Observable, shareReplay, tap } from 'rxjs';

@Service()
export class OrganizationDetailStore {
  private readonly route = inject(ActivatedRoute);

  readonly organizationId = toSignal(this.route.paramMap.pipe(map((p) => Number(p.get('id')))), {
    requireSync: true,
  });

  private readonly cache = new Map<string, Observable<unknown>>();
  private cachedFor: number | null = null;

  get<T>(organizationId: number, key: string, loader: () => Observable<T>): Observable<T> {
    if (this.cachedFor !== organizationId) {
      this.cache.clear();
      this.cachedFor = organizationId;
    }

    const cached = this.cache.get(key) as Observable<T> | undefined;

    if (cached) {
      return cached;
    }

    const entry: Observable<T> = loader().pipe(
      tap({
        error: () => {
          if (this.cache.get(key) === entry) {
            this.cache.delete(key);
          }
        },
      }),
      shareReplay({ bufferSize: 1, refCount: false }),
    );

    this.cache.set(key, entry);

    return entry;
  }

  invalidate(prefix: string): void {
    for (const key of this.cache.keys()) {
      if (key.startsWith(prefix)) {
        this.cache.delete(key);
      }
    }
  }
}

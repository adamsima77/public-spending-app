<?php

declare(strict_types=1);

namespace App\Services\Cache;

use Closure;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use LogicException;

trait RemembersByVersion
{
    private const MAX_CACHED_PAGE = 50;

    private const CACHEABLE_PER_PAGE = [5, 10, 25, 50, 100];

    protected function versionedCacheKey(string $key): string
    {
        return 'v' . (new CacheVersion())->current() . ':' . strtolower($key);
    }

    /**
     * @param array<array-key, mixed> $parameters
     */
    protected function versionedCacheKeyFor(string $key, array $parameters): string
    {
        $normalized = $this->normalizeCacheParameters($parameters);
        $json = json_encode($normalized, JSON_THROW_ON_ERROR);

        return $this->versionedCacheKey($key . ':' . md5($json));
    }

    /**
     * @param array<array-key, mixed> $parameters
     *
     * @return array<array-key, mixed>
     */
    protected function normalizeCacheParameters(array $parameters): array
    {
        $normalized = $this->normalizeCacheValue($parameters);
        ksort($normalized);

        return $normalized;
    }

    protected function normalizeFilterString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = trim($value);

        return $normalized === '' ? null : $normalized;
    }

    /**
     * @param list<string>|null $values
     *
     * @return list<string>|null
     */
    protected function normalizeFilterStrings(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $values = array_map('trim', $values);
        $values = array_values(array_unique(array_filter(
            $values,
            static fn(string $value): bool => $value !== '',
        )));
        sort($values, SORT_STRING);

        return $values;
    }

    /**
     * @template TValue
     *
     * @param Closure(): TValue $callback
     * @param Closure(mixed): bool|null $shouldCache
     *
     * @return TValue
     */
    protected function rememberVersioned(
        string $key,
        int $ttlSeconds,
        Closure $callback,
        bool $protectAgainstStampede = false,
        ?Closure $shouldCache = null,
    ): mixed {
        $store = Cache::store('redis');
        $ttl = $this->jitteredTtl($ttlSeconds);

        if (($cached = $store->get($key)) !== null
            && ($shouldCache === null || $shouldCache($cached))) {
            return $cached;
        }

        if (! $protectAgainstStampede) {
            $value = $callback();

            if ($shouldCache === null || $shouldCache($value)) {
                $store->put($key, $value, $ttl);
            }

            return $value;
        }

        $redisStore = $store->getStore();

        if (! $redisStore instanceof LockProvider) {
            throw new LogicException('The Redis cache store must provide atomic locks.');
        }

        $lock = $redisStore->lock($key . ':lock', 60);

        try {
            return $lock->block(1, function () use ($store, $key, $ttl, $callback, $shouldCache): mixed {
                if (($cached = $store->get($key)) !== null
                    && ($shouldCache === null || $shouldCache($cached))) {
                    return $cached;
                }

                $value = $callback();

                if ($shouldCache === null || $shouldCache($value)) {
                    $store->put($key, $value, $ttl);
                }

                return $value;
            });
        } catch (LockTimeoutException) {
            return $callback();
        }
    }

    /**
     * @param Closure(): array<int, int|string> $loadIds
     *
     * @return list<int|string>
     */
    protected function rememberLookupIds(string $name, Closure $loadIds): array
    {
        $ids = $this->rememberVersioned(
            $this->versionedCacheKey('lookup:' . $name),
            26 * 60 * 60,
            static fn(): array => array_values($loadIds()),
        );

        return $ids;
    }

    /**
     * @template TModel of Model
     *
     * @param class-string<TModel> $modelClass
     * @param list<int|string> $ids
     *
     * @return EloquentCollection<int, TModel>
     */
    protected function hydrateLookupModels(string $modelClass, array $ids): EloquentCollection
    {
        if ($ids === []) {
            return new EloquentCollection();
        }

        $models = $modelClass::query()->whereKey($ids)->get()->keyBy(
            static fn(Model $model): string => (string) $model->getKey(),
        );
        $ordered = array_values(array_filter(array_map(
            static fn(int|string $id): ?Model => $models->get((string) $id),
            $ids,
        )));

        return new EloquentCollection($ordered);
    }

    /**
     * @template TModel of Model
     *
     * @param Closure(): array{ids: list<int|string>, total: int} $loadIds
     * @param Closure(list<int|string>): iterable<TModel> $loadModels
     *
     * @return LengthAwarePaginator<int, TModel>
     */
    protected function rememberPaginatorIds(
        string $key,
        int $ttlSeconds,
        int $perPage,
        int $page,
        Closure $loadIds,
        Closure $loadModels,
    ): LengthAwarePaginator {
        if (
            $page < 1
            || $page > self::MAX_CACHED_PAGE
            || ! in_array($perPage, self::CACHEABLE_PER_PAGE, true)
        ) {
            $pageData = $loadIds();
        } else {
            $pageData = $this->rememberVersioned(
                $key,
                $ttlSeconds,
                $loadIds,
                shouldCache: static fn(mixed $value): bool => is_array($value)
                    && isset($value['ids'])
                    && is_array($value['ids'])
                    && $value['ids'] !== [],
            );
        }
        $ids = $pageData['ids'];
        $models = $ids === [] ? [] : $loadModels($ids);
        $modelsById = [];

        foreach ($models as $model) {
            $modelsById[(string) $model->getKey()] = $model;
        }

        $ordered = [];

        foreach ($ids as $id) {
            if (isset($modelsById[(string) $id])) {
                $ordered[] = $modelsById[(string) $id];
            }
        }

        return new LengthAwarePaginator(
            collect($ordered),
            $pageData['total'],
            $perPage,
            $page,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => 'page',
                'query' => request()->query(),
            ],
        );
    }

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel> $query
     *
     * @return array{ids: list<int|string>, total: int}
     */
    protected function loadPageIdsAndTotal(Builder $query, int $perPage, int $page): array
    {
        $idsQuery = (clone $query)->withoutEagerLoads();
        $idColumn = $idsQuery->getModel()->qualifyColumn($idsQuery->getModel()->getKeyName());
        $idsQuery->select($idColumn);
        $paginator = $idsQuery->paginate($perPage, [$idColumn], 'page', $page);

        return [
            'ids' => array_values($paginator->getCollection()
                ->map(static fn(Model $model): int|string => $model->getKey())
                ->all()),
            'total' => $paginator->total(),
        ];
    }

    /**
     * @param array<array-key, mixed> $value
     *
     * @return array<array-key, mixed>
     */
    private function normalizeCacheValue(array $value): array
    {
        $normalized = [];

        foreach ($value as $key => $item) {
            if ($item === null || $item === '') {
                continue;
            }

            if (is_string($item)) {
                $item = trim($item);

                if ($item === '') {
                    continue;
                }
            } elseif (is_array($item)) {
                $item = $this->normalizeCacheValue($item);

                if ($item === []) {
                    continue;
                }
            }

            $normalized[$key] = $item;
        }

        if (array_is_list($normalized)) {
            usort(
                $normalized,
                static fn(mixed $left, mixed $right): int => json_encode($left, JSON_THROW_ON_ERROR)
                    <=> json_encode($right, JSON_THROW_ON_ERROR),
            );
        } else {
            ksort($normalized);
        }

        return $normalized;
    }

    private function jitteredTtl(int $ttlSeconds): int
    {
        return random_int(
            max(1, (int) floor($ttlSeconds * 0.9)),
            max(1, (int) ceil($ttlSeconds * 1.1)),
        );
    }
}

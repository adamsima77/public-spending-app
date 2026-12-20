<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\CpvCodeFilters;
use App\Models\CpvCode;
use App\Services\Cache\RemembersByVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class CpvCodeService
{
    use RemembersByVersion;

    /** @return LengthAwarePaginator<int, CpvCode> */
    public function getAllCpvCodes(CpvCodeFilters $filters): LengthAwarePaginator
    {
        $query = CpvCode::query()->with(['parent']);
        $parentCode = $this->normalizeFilterString($filters->parentCode);

        foreach ([
            'level' => $filters->level,
            'parent_code' => $parentCode,
        ] as $field => $value) {
            if ($value !== null) {
                $query->where($field, $value);
            }
        }

        if ($filters->search !== null) {
            $query->where(function (Builder $query) use ($filters): void {
                $query->where('code', 'like', '%' . $filters->search . '%')
                    ->orWhere('name_sk', 'like', '%' . $filters->search . '%');
            });
        }

        $query->orderBy('code');

        if ($filters->search !== null) {
            return $query->paginate(
                $filters->pagination->perPage,
                ['*'],
                'page',
                $filters->pagination->page,
            );
        }

        $key = $this->versionedCacheKeyFor('cpv:list', [
            'level' => $filters->level,
            'parent_code' => $parentCode,
            'page' => $filters->pagination->page,
            'per_page' => $filters->pagination->perPage,
        ]);

        return $this->rememberPaginatorIds(
            $key,
            3 * 60 * 60,
            $filters->pagination->perPage,
            $filters->pagination->page,
            fn(): array => $this->loadPageIdsAndTotal(
                $query,
                $filters->pagination->perPage,
                $filters->pagination->page,
            ),
            fn(array $ids) => (clone $query)->whereKey($ids)->get(),
        );
    }
}

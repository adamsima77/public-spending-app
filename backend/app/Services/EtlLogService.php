<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\EtlLogFilters;
use App\Models\EtlLog;
use App\Services\Cache\RemembersByVersion;
use Illuminate\Pagination\LengthAwarePaginator;

class EtlLogService
{
    use RemembersByVersion;

    private const DETAIL_RELATIONS = ['file.status'];

    public function getLogDetail(EtlLog $etlLog): EtlLog
    {
        // Detail graphs are cached at the HTTP/Resource layer, outside this service.
        return $etlLog->load(self::DETAIL_RELATIONS);
    }

    /** @return LengthAwarePaginator<int, EtlLog> */
    public function getAllLogs(EtlLogFilters $filters): LengthAwarePaginator
    {
        $query = EtlLog::query()->with(['file.status']);
        $level = $this->normalizeFilterString($filters->level);
        $createdFrom = $this->normalizeFilterString($filters->createdFrom);
        $createdTo = $this->normalizeFilterString($filters->createdTo);

        foreach ([
            'file_id' => $filters->fileId,
            'level' => $level,
        ] as $field => $value) {
            if ($value !== null) {
                $query->where($field, $value);
            }
        }

        if ($filters->search !== null) {
            $query->where('message', 'like', '%' . $filters->search . '%');
        }

        if ($createdFrom !== null) {
            $query->whereDate('created_at', '>=', $createdFrom);
        }

        if ($createdTo !== null) {
            $query->whereDate('created_at', '<=', $createdTo);
        }

        $query->orderByDesc('created_at')->orderByDesc('id');

        if ($filters->search !== null) {
            return $query->paginate(
                $filters->pagination->perPage,
                ['*'],
                'page',
                $filters->pagination->page,
            );
        }

        $key = $this->versionedCacheKeyFor('etl-log:list', [
            'file_id' => $filters->fileId,
            'level' => $level,
            'created_from' => $createdFrom,
            'created_to' => $createdTo,
            'page' => $filters->pagination->page,
            'per_page' => $filters->pagination->perPage,
        ]);

        return $this->rememberPaginatorIds(
            $key,
            2 * 60 * 60,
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

<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\EtlLogFilters;
use App\Models\EtlLog;
use Illuminate\Pagination\LengthAwarePaginator;

class EtlLogService
{
    private const DETAIL_RELATIONS = ['file.status'];

    public function getLogDetail(EtlLog $etlLog): EtlLog
    {
        return $etlLog->load(self::DETAIL_RELATIONS);
    }

    /** @return LengthAwarePaginator<int, EtlLog> */
    public function getAllLogs(EtlLogFilters $filters): LengthAwarePaginator
    {
        $query = EtlLog::query()->with(['file.status']);

        foreach ([
            'file_id' => $filters->fileId,
            'level' => $filters->level,
        ] as $field => $value) {
            if ($value !== null) {
                $query->where($field, $value);
            }
        }

        if ($filters->search !== null) {
            $query->where('message', 'like', '%' . $filters->search . '%');
        }

        if ($filters->createdFrom !== null) {
            $query->whereDate('created_at', '>=', $filters->createdFrom);
        }

        if ($filters->createdTo !== null) {
            $query->whereDate('created_at', '<=', $filters->createdTo);
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                $filters->pagination->perPage,
                ['*'],
                'page',
                $filters->pagination->page,
            );
    }
}

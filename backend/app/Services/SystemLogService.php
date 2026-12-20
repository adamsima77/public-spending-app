<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\SystemLogFilters;
use App\Models\SystemLog;
use Illuminate\Pagination\LengthAwarePaginator;

class SystemLogService
{
    private const DETAIL_RELATIONS = ['user.role'];

    public function getLogDetail(SystemLog $systemLog): SystemLog
    {
        // Detail graphs are cached at the HTTP/Resource layer, outside this service.
        return $systemLog->load(self::DETAIL_RELATIONS);
    }

    /** @return LengthAwarePaginator<int, SystemLog> */
    public function getAllLogs(SystemLogFilters $filters): LengthAwarePaginator
    {
        $query = SystemLog::query()->with(['user.role']);

        foreach ([
            'type' => $filters->type,
            'event' => $filters->event,
            'method' => $filters->method,
            'user_id' => $filters->userId,
        ] as $field => $value) {
            if ($value !== null) {
                $query->where($field, $value);
            }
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

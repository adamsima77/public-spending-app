<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\DownloadedFileFilters;
use App\Models\DownloadedFile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class DownloadedFileService
{
    private const DETAIL_RELATIONS = ['status', 'logs'];

    public function getDownloadedFileDetail(DownloadedFile $downloadedFile): DownloadedFile
    {
        return $downloadedFile->load(self::DETAIL_RELATIONS);
    }

    /** @return LengthAwarePaginator<int, DownloadedFile> */
    public function getAllDownloadedFiles(DownloadedFileFilters $filters): LengthAwarePaginator
    {
        $query = DownloadedFile::query()->with(['status']);

        foreach ([
            'status_id' => $filters->statusId,
            'format' => $filters->format,
        ] as $field => $value) {
            if ($value !== null) {
                $query->where($field, $value);
            }
        }

        if ($filters->search !== null) {
            $query->where(function (Builder $query) use ($filters): void {
                $query->where('filename', 'like', '%' . $filters->search . '%')
                    ->orWhere('file_id', 'like', '%' . $filters->search . '%');
            });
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

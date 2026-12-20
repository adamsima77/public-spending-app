<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\DownloadedFileFilters;
use App\Models\DownloadedFile;
use App\Services\Cache\RemembersByVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class DownloadedFileService
{
    use RemembersByVersion;

    private const DETAIL_RELATIONS = ['status', 'logs'];

    public function getDownloadedFileDetail(DownloadedFile $downloadedFile): DownloadedFile
    {
        // Detail graphs are cached at the HTTP/Resource layer, outside this service.
        return $downloadedFile->load(self::DETAIL_RELATIONS);
    }

    /** @return LengthAwarePaginator<int, DownloadedFile> */
    public function getAllDownloadedFiles(DownloadedFileFilters $filters): LengthAwarePaginator
    {
        $query = DownloadedFile::query()->with(['status']);
        $format = $this->normalizeFilterString($filters->format);

        foreach ([
            'status_id' => $filters->statusId,
            'format' => $format,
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

        $query->orderByDesc('created_at')->orderByDesc('id');

        if ($filters->search !== null) {
            return $query->paginate(
                $filters->pagination->perPage,
                ['*'],
                'page',
                $filters->pagination->page,
            );
        }

        $key = $this->versionedCacheKeyFor('downloaded-file:list', [
            'status_id' => $filters->statusId,
            'format' => $format,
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

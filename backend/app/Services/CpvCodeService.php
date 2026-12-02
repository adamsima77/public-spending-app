<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\CpvCodeFilters;
use App\Models\CpvCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class CpvCodeService
{
    /** @return LengthAwarePaginator<int, CpvCode> */
    public function getAllCpvCodes(CpvCodeFilters $filters): LengthAwarePaginator
    {
        $query = CpvCode::query()->with(['parent']);

        foreach ([
            'level' => $filters->level,
            'parent_code' => $filters->parentCode,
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

        return $query->orderBy('code')->paginate(
            $filters->pagination->perPage,
            ['*'],
            'page',
            $filters->pagination->page,
        );
    }
}

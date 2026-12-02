<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\NutCodeData;
use App\DTOs\NutCodeIdData;
use App\DTOs\UpdateNutCodeData;
use App\Models\NutCode;
use Illuminate\Pagination\LengthAwarePaginator;

class NutCodeService
{
    /** @return LengthAwarePaginator<int, NutCode> */
    public function getNutCodes(): LengthAwarePaginator
    {
        return NutCode::paginate(15);
    }

    public function createNutCode(NutCodeData $data): void
    {
        NutCode::create($data->toArray());
    }

    public function updateNutCode(UpdateNutCodeData $data): void
    {
        NutCode::query()->findOrFail($data->nutCodeId)->update($data->toArray());
    }

    public function deleteNutCode(NutCodeIdData $data): void
    {
        NutCode::query()->findOrFail($data->nutCodeId)->delete();
    }
}

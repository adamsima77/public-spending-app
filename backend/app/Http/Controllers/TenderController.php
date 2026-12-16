<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\TenderResource;
use App\Models\LotTender;
use App\Services\TenderService;

class TenderController extends Controller
{
    public function show(LotTender $tender, TenderService $service): TenderResource
    {
        return new TenderResource($service->getTenderDetail($tender));
    }
}

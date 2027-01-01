<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\TenderResource;
use App\Models\LotTender;
use App\Services\TenderService;
use Dedoc\Scramble\Attributes\PathParameter;

class TenderController extends Controller
{
    #[PathParameter('tender', type: 'string', infer: false)]
    public function show(LotTender $tender, TenderService $service): TenderResource
    {
        return new TenderResource($service->getTenderDetail($tender));
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\NoticeLotIndexRequest;
use App\Http\Resources\NoticeLotResource;
use App\Models\NoticeLot;
use App\Services\NoticeLotService;
use Dedoc\Scramble\Attributes\PathParameter;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NoticeLotController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(NoticeLotIndexRequest $request, NoticeLotService $noticeLotService): AnonymousResourceCollection
    {
        $lots = $noticeLotService->getLots($request->toDto());

        return NoticeLotResource::collection($lots);
    }

    /**
     * Display the specified resource.
     */
    #[PathParameter('noticeLot', type: 'string', infer: false)]
    public function show(NoticeLot $noticeLot, NoticeLotService $noticeLotService): NoticeLotResource
    {
        return new NoticeLotResource($noticeLotService->getNoticeLotDetail($noticeLot));
    }
}

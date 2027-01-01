<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\NoticeIndexRequest;
use App\Http\Resources\NoticeKpiResource;
use App\Http\Resources\NoticeResource;
use App\Models\Notice;
use App\Services\NoticeService;
use Dedoc\Scramble\Attributes\PathParameter;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NoticeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(NoticeIndexRequest $request, NoticeService $noticeService): AnonymousResourceCollection
    {
        $notices = $noticeService->getNotices($request->toDto());

        return NoticeResource::collection($notices);
    }

    /**
     * Display the specified resource.
     */
    #[PathParameter('notice', type: 'string', infer: false)]
    public function show(Notice $notice, NoticeService $noticeService): NoticeResource
    {
        return new NoticeResource($noticeService->getNoticeDetail($notice));
    }

    public function getKpis(NoticeService $noticeService): NoticeKpiResource
    {
        return new NoticeKpiResource($noticeService->getKpis());
    }
}

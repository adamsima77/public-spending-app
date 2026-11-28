<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\OrganizationDetailRequest;
use App\Http\Resources\BuyerStatsResource;
use App\Http\Resources\LotTenderResource;
use App\Http\Resources\NoticeLotResource;
use App\Http\Resources\OrganizationSummaryResource;
use App\Http\Resources\OrganizationTimelineResource;
use App\Http\Resources\ProcedureResource;
use App\Http\Resources\SettledContractResource;
use App\Http\Resources\SupplierStatsResource;
use App\Models\Organization;
use App\Services\OrganizationDetailService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrganizationDetailController extends Controller
{
    public function summary(
        Organization $organization,
        OrganizationDetailService $service,
    ): OrganizationSummaryResource {
        return new OrganizationSummaryResource($service->summary($organization));
    }

    public function procedures(
        OrganizationDetailRequest $request,
        Organization $organization,
        OrganizationDetailService $service,
    ): AnonymousResourceCollection {
        return ProcedureResource::collection(
            $service->procedures($organization, $request->perPage()),
        );
    }

    public function buyerStats(
        Organization $organization,
        OrganizationDetailService $service,
    ): BuyerStatsResource {
        return new BuyerStatsResource($service->buyerStats($organization));
    }

    public function wonLots(
        OrganizationDetailRequest $request,
        Organization $organization,
        OrganizationDetailService $service,
    ): AnonymousResourceCollection {
        return NoticeLotResource::collection(
            $service->wonLots($organization, $request->perPage()),
        );
    }

    public function supplierStats(
        Organization $organization,
        OrganizationDetailService $service,
    ): SupplierStatsResource {
        return new SupplierStatsResource($service->supplierStats($organization));
    }

    public function tenders(
        OrganizationDetailRequest $request,
        Organization $organization,
        OrganizationDetailService $service,
    ): AnonymousResourceCollection {
        return LotTenderResource::collection(
            $service->tenders($organization, $request->perPage()),
        );
    }

    public function contracts(
        OrganizationDetailRequest $request,
        Organization $organization,
        OrganizationDetailService $service,
    ): AnonymousResourceCollection {
        return SettledContractResource::collection(
            $service->contracts($organization, $request->role(), $request->perPage()),
        );
    }

    public function timeline(
        Organization $organization,
        OrganizationDetailService $service,
    ): OrganizationTimelineResource {
        return new OrganizationTimelineResource($service->timeline($organization));
    }
}

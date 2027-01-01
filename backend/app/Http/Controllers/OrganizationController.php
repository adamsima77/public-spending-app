<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\OrganizationIndexRequest;
use App\Http\Resources\OrganizationKpisResource;
use App\Http\Resources\OrganizationResource;
use App\Models\Organization;
use App\Services\OrganizationService;
use Dedoc\Scramble\Attributes\PathParameter;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrganizationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(
        OrganizationIndexRequest $request,
        OrganizationService $organizationService,
    ): AnonymousResourceCollection {
        $organizations = $organizationService->getAllOrganizations($request->toDto());

        return OrganizationResource::collection($organizations);
    }

    /**
     * Display the specified resource.
     */
    #[PathParameter('organization', type: 'string', infer: false)]
    public function show(Organization $organization): OrganizationResource
    {
        return new OrganizationResource($organization);
    }

    /**
     * Get the KPIs for the organization.
     */
    public function getOrganizationKpis(OrganizationService $organizationService): OrganizationKpisResource
    {
        return new OrganizationKpisResource($organizationService->getOrganizationKpis());
    }
}

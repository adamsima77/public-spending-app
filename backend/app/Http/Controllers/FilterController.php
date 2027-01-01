<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\BuyerOptionsRequest;
use App\Http\Requests\CodeOptionsRequest;
use App\Http\Resources\BuyerOptionResource;
use App\Http\Resources\CodelistResource;
use App\Http\Resources\CpvCodeResource;
use App\Http\Resources\NutCodeResource;
use App\Http\Resources\OrganizationCountryResource;
use App\Services\CodelistService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FilterController extends Controller
{
    public function applicabilities(
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return CodelistResource::collection(
            $codelistService->applicabilities(),
        );
    }

    public function suppliers(
        BuyerOptionsRequest $request,
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return BuyerOptionResource::collection(
            $codelistService->suppliers($request->toDto()),
        );
    }

    public function awardCriterionTypes(
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return CodelistResource::collection(
            $codelistService->awardCriterionTypes(),
        );
    }

    public function awardOutcomes(
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return CodelistResource::collection(
            $codelistService->awardOutcomes(),
        );
    }

    public function companySizes(
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return CodelistResource::collection(
            $codelistService->companySizes(),
        );
    }

    public function contractNatures(
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return CodelistResource::collection(
            $codelistService->contractNatures(),
        );
    }

    public function durationUnits(
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return CodelistResource::collection(
            $codelistService->durationUnits(),
        );
    }

    public function formTypes(
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return CodelistResource::collection(
            $codelistService->formTypes(),
        );
    }

    public function legalBases(
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return CodelistResource::collection(
            $codelistService->legalBases(),
        );
    }

    public function nonAwardReasons(
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return CodelistResource::collection(
            $codelistService->nonAwardReasons(),
        );
    }

    public function noticeTypes(
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return CodelistResource::collection(
            $codelistService->noticeTypes(),
        );
    }

    public function permissions(
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return CodelistResource::collection(
            $codelistService->permissions(),
        );
    }

    public function procedureTypes(
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return CodelistResource::collection(
            $codelistService->procedureTypes(),
        );
    }

    public function reservedProcurement(
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return CodelistResource::collection(
            $codelistService->reservedProcurement(),
        );
    }

    public function submissionTypes(
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return CodelistResource::collection(
            $codelistService->submissionTypes(),
        );
    }

    public function organizationCountries(
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return OrganizationCountryResource::collection(
            $codelistService->organizationCountries(),
        );
    }

    public function buyers(
        BuyerOptionsRequest $request,
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return BuyerOptionResource::collection(
            $codelistService->buyers($request->toDto()),
        );
    }

    public function cpvCodes(
        CodeOptionsRequest $request,
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return CpvCodeResource::collection(
            $codelistService->cpvCodes($request->toDto()),
        );
    }

    public function nutCodes(
        CodeOptionsRequest $request,
        CodelistService $codelistService,
    ): AnonymousResourceCollection {
        return NutCodeResource::collection(
            $codelistService->nutCodes($request->toDto()),
        );
    }
}

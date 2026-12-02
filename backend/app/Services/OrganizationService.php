<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\OrganizationFilters;
use App\DTOs\OrganizationKpisData;
use App\Models\LotSupplier;
use App\Models\Organization;
use App\Models\Procedure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class OrganizationService
{
    /** @return LengthAwarePaginator<int, Organization> */
    public function getAllOrganizations(OrganizationFilters $filters): LengthAwarePaginator
    {
        $query = Organization::query()->with(['nutCode', 'companySize']);

        if ($filters->search !== null) {
            $query->where(function (Builder $query) use ($filters): void {
                $query->where('name', 'like', '%' . $filters->search . '%')
                    ->orWhere('cin', 'like', '%' . $filters->search . '%')
                    ->orWhere('tin', 'like', '%' . $filters->search . '%');
            });
        }

        $hasCompanySizeFilter = $filters->companySizes !== null && $filters->companySizes !== [];
        $includesOrganizationsWithoutCompanySize = $filters->withoutCompanySize === true;

        if ($hasCompanySizeFilter || $includesOrganizationsWithoutCompanySize) {
            $query->where(function (Builder $q) use ($filters): void {
                if ($filters->companySizes !== null && $filters->companySizes !== []) {
                    $companySizes = $filters->companySizes;

                    if (in_array('sme', $companySizes, true)) {
                        $companySizes = array_values(array_unique([
                            ...$companySizes,
                            'micro',
                            'small',
                            'medium',
                        ]));
                    }

                    $q->whereIn('company_size', $companySizes);
                }

                if ($filters->withoutCompanySize === true) {
                    $q->orWhereNull('company_size');
                }
            });
        }

        if ($filters->countries !== null && $filters->countries !== []) {
            $query->whereIn('country', $filters->countries);
        }

        if ($filters->roles !== null && $filters->roles !== []) {
            $buyerIds = Procedure::query()
                ->select('buyer_id')
                ->whereNotNull('buyer_id');
            $supplierIds = LotSupplier::query()->select('organization_id');
            $tenderOrganizationIds = DB::table('lot_tender_organizations')
                ->select('organization_id');

            $query->where(function (Builder $q) use (
                $filters,
                $buyerIds,
                $supplierIds,
                $tenderOrganizationIds,
            ): void {
                foreach ($filters->roles as $role) {
                    $roleQuery = match ($role) {
                        'buyer' => fn(Builder $roleQuery) => $roleQuery->whereIn('id', $buyerIds),
                        'supplier' => fn(Builder $roleQuery) => $roleQuery->whereIn('id', $supplierIds),
                        'tender_organization' => fn(Builder $roleQuery) => $roleQuery->whereIn('id', $tenderOrganizationIds),
                        'other' => fn(Builder $roleQuery) => $roleQuery
                            ->whereNotIn('id', $buyerIds)
                            ->whereNotIn('id', $supplierIds)
                            ->whereNotIn('id', $tenderOrganizationIds),
                    };

                    $q->orWhere($roleQuery);
                }
            });
        }

        $sort = $filters->sort;
        $direction = $filters->direction === 'desc' ? 'desc' : 'asc';

        return $query
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate(
                $filters->pagination->perPage,
                ['*'],
                'page',
                $filters->pagination->page,
            );
    }

    public function getOrganizationKpis(): OrganizationKpisData
    {
        $buyerIds = Procedure::query()
            ->select('buyer_id')
            ->whereNotNull('buyer_id');

        $supplierIds = LotSupplier::query()->select('organization_id');

        $suppliers = Organization::whereIn('id', $supplierIds)->count();

        $smeSuppliers = Organization::whereIn('id', $supplierIds)
            ->whereIn('company_size', ['micro', 'small', 'medium', 'sme']) // skontroluj reálne hodnoty
            ->count();

        return new OrganizationKpisData(
            totalOrganizations: Organization::count(),
            buyers: Organization::whereIn('id', $buyerIds)->count(),
            suppliers: $suppliers,
            countries: Organization::whereNotNull('country')->distinct()->count('country'),
            smeSuppliersPct: $suppliers > 0
                ? round($smeSuppliers / $suppliers * 100, 1)
                : null,
        );
    }
}

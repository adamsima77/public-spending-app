<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\OrganizationFilters;
use App\DTOs\OrganizationKpisData;
use App\Models\LotSupplier;
use App\Models\Organization;
use App\Models\Procedure;
use App\Services\Cache\RemembersByVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use UnhandledMatchError;

class OrganizationService
{
    use RemembersByVersion;

    public function getByIdentifier(string $identifier): Organization
    {
        if (ctype_digit($identifier)) {
            return Organization::query()->findOrFail((int) $identifier);
        }

        $separator = str_contains($identifier, '~') ? '~' : '-';
        [$type, $country, $value] = array_pad(explode($separator, $identifier, 3), 3, null);

        if ($type === 'id' && ctype_digit((string) $country) && $value === null) {
            return Organization::query()->findOrFail((int) $country);
        }

        if (! in_array($type, ['cin', 'tin'], true) || $country === null || $value === null || $value === '') {
            abort(404);
        }

        $column = $type;

        return Organization::query()
            ->where($column, $value)
            ->where(function (Builder $query) use ($country): void {
                if ($country === '_') {
                    $query->whereNull('country')->orWhere('country', '');

                    return;
                }

                $query->where('country', $country);
            })
            ->firstOrFail();
    }

    /** @return LengthAwarePaginator<int, Organization> */
    public function getAllOrganizations(OrganizationFilters $filters): LengthAwarePaginator
    {
        $query = Organization::query()->with(['nutCode', 'companySize']);
        $companySizes = $this->normalizeFilterStrings($filters->companySizes);
        $countries = $this->normalizeFilterStrings($filters->countries);
        $roles = $this->normalizeFilterStrings($filters->roles);

        if ($filters->search !== null) {
            $query->where(function (Builder $query) use ($filters): void {
                $query->where('name', 'like', '%' . $filters->search . '%')
                    ->orWhere('cin', 'like', '%' . $filters->search . '%')
                    ->orWhere('tin', 'like', '%' . $filters->search . '%');
            });
        }

        $hasCompanySizeFilter = $companySizes !== null && $companySizes !== [];
        $includesOrganizationsWithoutCompanySize = $filters->withoutCompanySize === true;

        if ($hasCompanySizeFilter || $includesOrganizationsWithoutCompanySize) {
            $query->where(function (Builder $q) use ($filters, $companySizes): void {
                if ($companySizes !== null && $companySizes !== []) {
                    $filteredCompanySizes = $companySizes;

                    if (in_array('sme', $filteredCompanySizes, true)) {
                        $filteredCompanySizes = array_values(array_unique([
                            ...$filteredCompanySizes,
                            'micro',
                            'small',
                            'medium',
                        ]));
                    }

                    $q->whereIn('company_size', $filteredCompanySizes);
                }

                if ($filters->withoutCompanySize === true) {
                    $q->orWhereNull('company_size');
                }
            });
        }

        if ($countries !== null && $countries !== []) {
            $query->whereIn('country', $countries);
        }

        if ($roles !== null && $roles !== []) {
            $buyerIds = Procedure::query()
                ->select('buyer_id')
                ->whereNotNull('buyer_id');
            $supplierIds = LotSupplier::query()->select('organization_id');
            $tenderOrganizationIds = DB::table('lot_tender_organizations')
                ->select('organization_id');

            $query->where(function (Builder $q) use (
                $roles,
                $buyerIds,
                $supplierIds,
                $tenderOrganizationIds,
            ): void {
                foreach ($roles as $role) {
                    $roleQuery = match ($role) {
                        'buyer' => fn(Builder $roleQuery) => $roleQuery->whereIn('id', $buyerIds),
                        'supplier' => fn(Builder $roleQuery) => $roleQuery->whereIn('id', $supplierIds),
                        'tender_organization' => fn(Builder $roleQuery) => $roleQuery->whereIn('id', $tenderOrganizationIds),
                        'other' => fn(Builder $roleQuery) => $roleQuery
                            ->whereNotIn('id', $buyerIds)
                            ->whereNotIn('id', $supplierIds)
                            ->whereNotIn('id', $tenderOrganizationIds),
                        default => throw new UnhandledMatchError(),
                    };

                    $q->orWhere($roleQuery);
                }
            });
        }

        $allowedSorts = ['name', 'country', 'company_size', 'id'];
        $sort = in_array($filters->sort, $allowedSorts, true) ? $filters->sort : 'name';
        $direction = $filters->direction === 'desc' ? 'desc' : 'asc';

        $query->orderBy($sort, $direction)->orderBy('id');

        if ($filters->search !== null) {
            return $query->paginate(
                $filters->pagination->perPage,
                ['*'],
                'page',
                $filters->pagination->page,
            );
        }

        $key = $this->versionedCacheKeyFor('organization:list', [
            'company_sizes' => $companySizes,
            'without_company_size' => $filters->withoutCompanySize,
            'countries' => $countries,
            'roles' => $roles,
            'sort' => $sort,
            'direction' => $direction,
            'page' => $filters->pagination->page,
            'per_page' => $filters->pagination->perPage,
        ]);

        return $this->rememberPaginatorIds(
            $key,
            3 * 60 * 60,
            $filters->pagination->perPage,
            $filters->pagination->page,
            fn(): array => $this->loadPageIdsAndTotal(
                $query,
                $filters->pagination->perPage,
                $filters->pagination->page,
            ),
            fn(array $ids) => (clone $query)->whereKey($ids)->get(),
        );
    }

    public function getOrganizationKpis(): OrganizationKpisData
    {
        $payload = $this->rememberVersioned(
            $this->versionedCacheKey('organization:kpi'),
            26 * 60 * 60,
            function (): array {
                $buyerIds = Procedure::query()
                    ->select('buyer_id')
                    ->whereNotNull('buyer_id');
                $supplierIds = LotSupplier::query()->select('organization_id');
                $suppliers = Organization::whereIn('id', $supplierIds)->count();
                $smeSuppliers = Organization::whereIn('id', $supplierIds)
                    ->whereIn('company_size', ['micro', 'small', 'medium', 'sme'])
                    ->count();

                return [
                    'totalOrganizations' => Organization::count(),
                    'buyers' => Organization::whereIn('id', $buyerIds)->count(),
                    'suppliers' => $suppliers,
                    'countries' => Organization::whereNotNull('country')->distinct()->count('country'),
                    'smeSuppliersPct' => $suppliers > 0
                        ? round($smeSuppliers / $suppliers * 100, 1)
                        : null,
                ];
            },
            true,
        );

        return new OrganizationKpisData(
            totalOrganizations: (int) $payload['totalOrganizations'],
            buyers: (int) $payload['buyers'],
            suppliers: (int) $payload['suppliers'],
            countries: (int) $payload['countries'],
            smeSuppliersPct: $payload['smeSuppliersPct'] === null
                ? null
                : (float) $payload['smeSuppliersPct'],
        );
    }
}

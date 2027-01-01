<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\BuyerOptionsData;
use App\DTOs\CodeOptionsData;
use App\Models\ClApplicability;
use App\Models\ClAwardCriterionType;
use App\Models\ClAwardOutcome;
use App\Models\ClCompanySize;
use App\Models\ClContractNature;
use App\Models\ClDurationUnit;
use App\Models\ClFormType;
use App\Models\ClLegalBasis;
use App\Models\ClNonAwardReason;
use App\Models\ClNoticeType;
use App\Models\ClPermission;
use App\Models\ClProcedureType;
use App\Models\ClReservedProcurement;
use App\Models\ClSubmissionType;
use App\Models\CpvCode;
use App\Models\NutCode;
use App\Models\Organization;
use App\Services\Cache\RemembersByVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use UnexpectedValueException;

class CodelistService
{
    use RemembersByVersion;

    private const CODE_OPTIONS_LIMIT = 5;

    /** @return Collection<int, CpvCode> */
    public function cpvCodes(CodeOptionsData $data): Collection
    {
        $query = CpvCode::query();
        $this->applyCodeOptions($query, $data);

        return $query->get();
    }

    /** @return Collection<int, NutCode> */
    public function nutCodes(CodeOptionsData $data): Collection
    {
        $query = NutCode::query();
        $this->applyCodeOptions($query, $data);

        return $query->get();
    }

    /** @return Collection<int, ClApplicability> */
    public function applicabilities(): Collection
    {
        $ids = $this->rememberLookupIds(
            'applicabilities',
            fn(): array => ClApplicability::query()->orderBy('code')->pluck('code')->all(),
        );

        return $this->hydrateLookupModels(ClApplicability::class, $ids);
    }

    /** @return SupportCollection<int, string> */
    public function organizationCountries(): SupportCollection
    {
        $countries = $this->rememberVersioned(
            $this->versionedCacheKey('lookup:organization-countries'),
            26 * 60 * 60,
            fn(): array => Organization::query()
                ->whereNotNull('country')
                ->where('country', '<>', '')
                ->distinct()
                ->orderBy('country')
                ->pluck('country')
                ->all(),
        );

        if (! is_array($countries)) {
            throw new UnexpectedValueException('Cached organization countries must be an array.');
        }

        return collect(array_map(static function (mixed $country): string {
            if (! is_string($country)) {
                throw new UnexpectedValueException('Cached organization country values must be strings.');
            }

            return $country;
        }, $countries));
    }

    /** @return Collection<int, Organization> */
    public function suppliers(BuyerOptionsData $data): Collection
    {
        return Organization::query()
            ->whereNotNull('name')
            ->where(function (Builder $query) use ($data): void {
                $query->where(function (Builder $q) use ($data): void {
                    $q->has('suppliedLots')
                        ->when($data->search, fn(Builder $w, string $term) => $w
                            ->where('name', 'ilike', '%' . addcslashes($term, '%_\\') . '%'));
                });

                if ($data->selectedId !== null) {
                    $query->orWhere('id', $data->selectedId);
                }
            })
            // vybraný musí byť prvý, inak ho môže odrezať limit
            ->when($data->selectedId, fn(Builder $q, int $id) => $q->orderByRaw('id = ? desc', [$id]))
            ->orderBy('name')
            ->limit($data->limit)
            ->get(['id', 'name']);
    }

    /** @return Collection<int, ClAwardCriterionType> */
    public function awardCriterionTypes(): Collection
    {
        $ids = $this->rememberLookupIds(
            'award-criterion-types',
            fn(): array => ClAwardCriterionType::query()->orderBy('code')->pluck('code')->all(),
        );

        return $this->hydrateLookupModels(ClAwardCriterionType::class, $ids);
    }

    /** @return Collection<int, ClAwardOutcome> */
    public function awardOutcomes(): Collection
    {
        $ids = $this->rememberLookupIds(
            'award-outcomes',
            fn(): array => ClAwardOutcome::query()->orderBy('code')->pluck('code')->all(),
        );

        return $this->hydrateLookupModels(ClAwardOutcome::class, $ids);
    }

    /** @return Collection<int, ClCompanySize> */
    public function companySizes(): Collection
    {
        $ids = $this->rememberLookupIds(
            'company-sizes',
            fn(): array => ClCompanySize::query()->orderBy('code')->pluck('code')->all(),
        );

        return $this->hydrateLookupModels(ClCompanySize::class, $ids);
    }

    /** @return Collection<int, ClContractNature> */
    public function contractNatures(): Collection
    {
        $ids = $this->rememberLookupIds(
            'contract-natures',
            fn(): array => ClContractNature::query()->orderBy('code')->pluck('code')->all(),
        );

        return $this->hydrateLookupModels(ClContractNature::class, $ids);
    }

    /** @return Collection<int, ClDurationUnit> */
    public function durationUnits(): Collection
    {
        $ids = $this->rememberLookupIds(
            'duration-units',
            fn(): array => ClDurationUnit::query()->orderBy('code')->pluck('code')->all(),
        );

        return $this->hydrateLookupModels(ClDurationUnit::class, $ids);
    }

    /** @return Collection<int, ClFormType> */
    public function formTypes(): Collection
    {
        $ids = $this->rememberLookupIds(
            'form-types',
            fn(): array => ClFormType::query()->orderBy('code')->pluck('code')->all(),
        );

        return $this->hydrateLookupModels(ClFormType::class, $ids);
    }

    /** @return Collection<int, ClLegalBasis> */
    public function legalBases(): Collection
    {
        $ids = $this->rememberLookupIds(
            'legal-bases',
            fn(): array => ClLegalBasis::query()->orderBy('code')->pluck('code')->all(),
        );

        return $this->hydrateLookupModels(ClLegalBasis::class, $ids);
    }

    /** @return Collection<int, ClNonAwardReason> */
    public function nonAwardReasons(): Collection
    {
        $ids = $this->rememberLookupIds(
            'non-award-reasons',
            fn(): array => ClNonAwardReason::query()->orderBy('code')->pluck('code')->all(),
        );

        return $this->hydrateLookupModels(ClNonAwardReason::class, $ids);
    }

    /** @return Collection<int, ClNoticeType> */
    public function noticeTypes(): Collection
    {
        $ids = $this->rememberLookupIds(
            'notice-types',
            fn(): array => ClNoticeType::query()->orderBy('code')->pluck('code')->all(),
        );

        return $this->hydrateLookupModels(ClNoticeType::class, $ids);
    }

    /** @return Collection<int, ClPermission> */
    public function permissions(): Collection
    {
        $ids = $this->rememberLookupIds(
            'permissions',
            fn(): array => ClPermission::query()->orderBy('code')->pluck('code')->all(),
        );

        return $this->hydrateLookupModels(ClPermission::class, $ids);
    }

    /** @return Collection<int, ClProcedureType> */
    public function procedureTypes(): Collection
    {
        $ids = $this->rememberLookupIds(
            'procedure-types',
            fn(): array => ClProcedureType::query()->orderBy('code')->pluck('code')->all(),
        );

        return $this->hydrateLookupModels(ClProcedureType::class, $ids);
    }

    /** @return Collection<int, ClReservedProcurement> */
    public function reservedProcurement(): Collection
    {
        $ids = $this->rememberLookupIds(
            'reserved-procurement',
            fn(): array => ClReservedProcurement::query()->orderBy('code')->pluck('code')->all(),
        );

        return $this->hydrateLookupModels(ClReservedProcurement::class, $ids);
    }

    /** @return Collection<int, ClSubmissionType> */
    public function submissionTypes(): Collection
    {
        $ids = $this->rememberLookupIds(
            'submission-types',
            fn(): array => ClSubmissionType::query()->orderBy('code')->pluck('code')->all(),
        );

        return $this->hydrateLookupModels(ClSubmissionType::class, $ids);
    }

    /** @return Collection<int, Organization> */
    public function buyers(BuyerOptionsData $data): Collection
    {
        return Organization::query()
            ->whereNotNull('name')
            ->where(function (Builder $query) use ($data): void {
                $query->buyersWithContracts();

                if ($data->selectedId !== null) {
                    $query->orWhere('id', $data->selectedId);
                }
            })
            ->when($data->search, fn(Builder $query, string $term) => $query->where(
                fn(Builder $q) => $q
                    ->where('name', 'ilike', '%' . addcslashes($term, '%_\\') . '%')
                    ->when($data->selectedId, fn(Builder $w) => $w->orWhere('id', $data->selectedId)),
            ))
            ->orderBy('name')
            ->limit($data->limit)
            ->get(['id', 'name']);
    }

    /** @param Builder<CpvCode>|Builder<NutCode> $query */
    private function applyCodeOptions(Builder $query, CodeOptionsData $data): void
    {
        $search = trim($data->search ?? '');
        $selectedCode = trim($data->selectedCode ?? '');

        if ($search === '' && $selectedCode === '') {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where(function (Builder $query) use ($search, $selectedCode): void {
            if ($search !== '') {
                $like = '%' . mb_strtolower($search) . '%';
                $query->whereRaw('LOWER(code) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(name_sk) LIKE ?', [$like]);
            }

            if ($selectedCode !== '') {
                if ($search === '') {
                    $query->where('code', $selectedCode);
                } else {
                    $query->orWhere('code', $selectedCode);
                }
            }
        })
            ->when($selectedCode !== '', fn(Builder $query) => $query
                ->orderByRaw('code = ? desc', [$selectedCode]))
            ->orderBy('code')
            ->limit(self::CODE_OPTIONS_LIMIT);
    }
}

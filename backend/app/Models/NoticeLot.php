<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NoticeLot extends Model
{
    protected $fillable = [
        'procedure_id',
        'lot_reference',
        'title',
        'description',
        'estimated_value',
        'estimated_currency',
        'main_cpv',
        'nuts_code',
        'place_of_performance',
        'award_criterion',
        'submission_deadline',
        'document_url',
        'detail_url',
        'duration_value',
        'duration_unit',
        'eu_funded',
        'eordering_allowed',
        'epayment_allowed',
        'einvoicing',
        'variants_allowed',
        'reserved_execution',
        'reserved_participation',
        'framework_max_value',
        'framework_max_currency',
        'extra_fields',
    ];

    protected $casts = [
        'submission_deadline' => 'datetime',
        'estimated_value' => 'decimal:2',
        'framework_max_value' => 'decimal:2',
        'duration_value' => 'integer',
        'eu_funded' => 'boolean',
        'eordering_allowed' => 'boolean',
        'epayment_allowed' => 'boolean',
        'extra_fields' => 'array',
    ];

    /** @return BelongsTo<Procedure, $this> */
    public function procedure(): BelongsTo
    {
        return $this->belongsTo(Procedure::class);
    }

    /** @return BelongsTo<ClDurationUnit, $this> */
    public function durationUnit(): BelongsTo
    {
        return $this->belongsTo(ClDurationUnit::class, 'duration_unit', 'code');
    }

    /** @return BelongsTo<ClAwardCriterionType, $this> */
    public function awardCriterionType(): BelongsTo
    {
        return $this->belongsTo(ClAwardCriterionType::class, 'award_criterion', 'code');
    }

    /** @return BelongsTo<ClReservedProcurement, $this> */
    public function reservedExecutionType(): BelongsTo
    {
        return $this->belongsTo(ClReservedProcurement::class, 'reserved_execution', 'code');
    }

    /** @return BelongsTo<ClReservedProcurement, $this> */
    public function reservedParticipationType(): BelongsTo
    {
        return $this->belongsTo(ClReservedProcurement::class, 'reserved_participation', 'code');
    }

    /** @return BelongsTo<ClPermission, $this> */
    public function einvoicingPermission(): BelongsTo
    {
        return $this->belongsTo(ClPermission::class, 'einvoicing', 'code');
    }

    /** @return BelongsTo<ClApplicability, $this> */
    public function variantsApplicability(): BelongsTo
    {
        return $this->belongsTo(ClApplicability::class, 'variants_allowed', 'code');
    }

    /** @return BelongsTo<CpvCode, $this> */
    public function cpvCode(): BelongsTo
    {
        return $this->belongsTo(CpvCode::class, 'main_cpv', 'code');
    }

    /** @return BelongsTo<NutCode, $this> */
    public function nutCode(): BelongsTo
    {
        return $this->belongsTo(NutCode::class, 'nuts_code', 'code');
    }

    /** @return BelongsToMany<Organization, $this, LotSupplier, 'pivot'> */
    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'lot_suppliers', 'lot_id', 'organization_id')
            ->using(LotSupplier::class)
            ->withPivot('winning_amount', 'winning_currency', 'notice_record_id')
            ->withTimestamps();
    }

    /** @return HasMany<LotResult, $this> */
    public function lotResults(): HasMany
    {
        return $this->hasMany(LotResult::class, 'lot_id');
    }

    /** @return HasMany<LotTender, $this> */
    public function tenders(): HasMany
    {
        return $this->hasMany(LotTender::class, 'lot_id');
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->whereHas('lotResults', fn(Builder $q) => $q->current());
    }

    public function scopeInEur(Builder $query): Builder
    {
        return $query->where('estimated_currency', 'EUR');
    }

    public function scopeEuFunded(Builder $query): Builder
    {
        return $query->where('eu_funded', true);
    }

    /** @return HasMany<LotSupplier, $this> */
    public function lotSuppliers(): HasMany
    {
        return $this->hasMany(LotSupplier::class, 'lot_id');
    }
}

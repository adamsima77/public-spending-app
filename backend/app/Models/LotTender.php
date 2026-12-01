<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LotTender extends Model
{
    protected $fillable = [
        'notice_id',
        'notice_record_id',
        'lot_reference',
        'lot_id',
        'tender_value',
        'tender_currency',
        'tendering_party_ref',
        'rank',
        'subcontracting',
        'extra_fields',
    ];

    protected $casts = [
        'lot_id' => 'integer',
        'notice_record_id' => 'integer',
        'rank' => 'integer',
        'tender_value' => 'decimal:2',
        'extra_fields' => 'array',
    ];

    /** @return BelongsTo<NoticeLot, $this> */
    public function lot(): BelongsTo
    {
        return $this->belongsTo(NoticeLot::class, 'lot_id');
    }

    /** @return BelongsTo<Notice, $this> */
    public function notice(): BelongsTo
    {
        return $this->belongsTo(Notice::class, 'notice_record_id');
    }

    /** @return BelongsTo<ClApplicability, $this> */
    public function subcontractingApplicability(): BelongsTo
    {
        return $this->belongsTo(ClApplicability::class, 'subcontracting', 'code');
    }

    /** @return BelongsToMany<Organization, $this> */
    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'lot_tender_organizations');
    }

    /** @return BelongsToMany<SettledContract, $this> */
    public function settledContracts(): BelongsToMany
    {
        return $this->belongsToMany(
            SettledContract::class,
            'settled_contract_tenders',
            'lot_tender_id',
            'settled_contract_id',
        );
    }

    public function scopeWithIsWinner(Builder $query): Builder
    {
        return $query->withExists([
            'organizations as is_winner' => fn(Builder $q) => $q->whereIn(
                'organizations.id',
                LotSupplier::query()
                    ->select('organization_id')
                    ->whereColumn('lot_suppliers.lot_id', 'lot_tenders.lot_id')
                    ->whereColumn('lot_suppliers.notice_record_id', 'lot_tenders.notice_record_id'),
            ),
        ]);
    }
}

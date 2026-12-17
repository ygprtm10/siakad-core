<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Canonical reference model for honorarium rate schedules (Tarif Honor / list-honortarif).
 */
class RefHonorRate extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_honor_rates';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'rate_amount' => 0.00,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_honor_type_id',
        'ref_employee_type_id',
        'ref_functional_position_id',
        'ref_structural_position_id',
        'ref_education_level_id',
        'rate_amount',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ref_honor_type_id' => 'integer',
            'ref_employee_type_id' => 'integer',
            'ref_functional_position_id' => 'integer',
            'ref_structural_position_id' => 'integer',
            'ref_education_level_id' => 'integer',
            'rate_amount' => 'decimal:2',
        ];
    }

    /**
     * Configure activity logging options for honorarium rates.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('reference')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Check whether an exact combination of all five reference keys already exists,
     * handling NULL columns explicitly for SQLite and MySQL parity.
     */
    public static function hasDuplicateCombination(
        int $honorTypeId,
        int $employeeTypeId,
        ?int $functionalPositionId,
        ?int $structuralPositionId,
        ?int $educationLevelId,
        ?int $ignoreId = null,
    ): bool {
        $query = static::query()
            ->where('ref_honor_type_id', $honorTypeId)
            ->where('ref_employee_type_id', $employeeTypeId);

        if ($functionalPositionId === null) {
            $query->whereNull('ref_functional_position_id');
        } else {
            $query->where('ref_functional_position_id', $functionalPositionId);
        }

        if ($structuralPositionId === null) {
            $query->whereNull('ref_structural_position_id');
        } else {
            $query->where('ref_structural_position_id', $structuralPositionId);
        }

        if ($educationLevelId === null) {
            $query->whereNull('ref_education_level_id');
        } else {
            $query->where('ref_education_level_id', $educationLevelId);
        }

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }

    /**
     * Honorarium type applied by this rate entry.
     *
     * @return BelongsTo<RefHonorType, $this>
     */
    public function honorType(): BelongsTo
    {
        return $this->belongsTo(RefHonorType::class, 'ref_honor_type_id');
    }

    /**
     * Employee type eligible for this honorarium rate.
     *
     * @return BelongsTo<RefEmployeeType, $this>
     */
    public function employeeType(): BelongsTo
    {
        return $this->belongsTo(RefEmployeeType::class, 'ref_employee_type_id');
    }

    /**
     * Optional functional position filter (null applies to all functional positions).
     *
     * @return BelongsTo<RefFunctionalPosition, $this>
     */
    public function functionalPosition(): BelongsTo
    {
        return $this->belongsTo(RefFunctionalPosition::class, 'ref_functional_position_id');
    }

    /**
     * Optional structural position filter (null applies to all structural positions).
     *
     * @return BelongsTo<RefStructuralPosition, $this>
     */
    public function structuralPosition(): BelongsTo
    {
        return $this->belongsTo(RefStructuralPosition::class, 'ref_structural_position_id');
    }

    /**
     * Optional education level filter (null applies to all education levels).
     *
     * @return BelongsTo<RefEducationLevel, $this>
     */
    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(RefEducationLevel::class, 'ref_education_level_id');
    }
}

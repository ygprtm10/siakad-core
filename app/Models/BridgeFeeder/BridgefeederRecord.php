<?php

namespace App\Models\BridgeFeeder;

use App\Enums\BridgefeederEntityType;
use App\Enums\BridgefeederSyncStatus;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Unified staging and Neo Feeder comparison ledger across all BridgeFeeder reporting entities.
 */
class BridgefeederRecord extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'bridgefeeder_records';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'entity_type',
        'ref_academic_period_id',
        'ref_study_program_id',
        'siakad_source_id',
        'feeder_id',
        'record_code',
        'record_title',
        'payload',
        'sync_status',
        'validation_message',
        'last_downloaded_at',
        'last_synced_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entity_type' => BridgefeederEntityType::class,
            'payload' => 'array',
            'sync_status' => BridgefeederSyncStatus::class,
            'last_downloaded_at' => 'datetime',
            'last_synced_at' => 'datetime',
        ];
    }

    /**
     * Get the academic period associated with this staged record.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * Get the study program associated with this staged record.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'ref_study_program_id')->withoutUnitScope();
    }

    /**
     * Scope records to a given entity type.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForEntity(Builder $query, BridgefeederEntityType|string $entityType): Builder
    {
        $value = $entityType instanceof BridgefeederEntityType ? $entityType->value : $entityType;

        return $query->where('entity_type', $value);
    }
}

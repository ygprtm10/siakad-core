<?php

namespace App\Models\BridgeFeeder;

use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mapping between local SIAKAD study programs and Neo Feeder PDDikti Prodi identifiers.
 */
class BridgefeederProgramMapping extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'bridgefeeder_program_mappings';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_study_program_id',
        'feeder_prodi_id',
        'feeder_prodi_code',
        'feeder_prodi_name',
        'is_connected',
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
            'is_connected' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    /**
     * Get the mapped local SIAKAD study program.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'ref_study_program_id')->withoutUnitScope();
    }
}

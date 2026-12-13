<?php

namespace App\Models\Reference;

use App\Models\Admission\AdmissionTrackProgramType;
use App\Models\Admission\AdmissionTrackStudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for SPMB program types (Jenis Program).
 */
class RefProgramType extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_program_types';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'is_ipc',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_ipc' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for program type references.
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
     * Get registration period program type rules referencing this program type master record.
     *
     * @return HasMany<AdmissionTrackProgramType, $this>
     */
    public function trackProgramTypes(): HasMany
    {
        return $this->hasMany(AdmissionTrackProgramType::class, 'ref_program_type_id');
    }

    /**
     * Get study program distributions referencing this program type master record.
     *
     * @return HasMany<AdmissionTrackStudyProgram, $this>
     */
    public function studyProgramDistributions(): HasMany
    {
        return $this->hasMany(AdmissionTrackStudyProgram::class, 'ref_program_type_id');
    }
}

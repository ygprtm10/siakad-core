<?php

namespace App\Models\StudentAffairs;

use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Study Program SKPI (Diploma Supplement) configuration record backing
 * SIM Akademik Kemahasiswaan > SKPI > Setting Informasi Prodi.
 */
class SkpiProgramSetting extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'skpi_program_settings';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'study_program_id',
        'further_education_level_id',
        'admission_requirements',
        'admission_requirements_en',
        'study_duration',
        'education_type',
        'education_type_en',
        'further_education_type',
        'further_education_type_en',
        'kkni_level',
        'professional_status',
        'instruction_language',
        'instruction_language_en',
        'skpi_number_format',
        'kkni_introduction',
        'kkni_introduction_en',
        'kkni_info',
        'kkni_info_en',
        'working_capability',
        'working_capability_en',
        'knowledge_competency',
        'knowledge_competency_en',
        'special_attitude',
        'special_attitude_en',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'study_program_id' => 'integer',
            'further_education_level_id' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('student_affairs')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'study_program_id')->withoutUnitScope();
    }

    /**
     * @return BelongsTo<RefEducationLevel, $this>
     */
    public function furtherEducationLevel(): BelongsTo
    {
        return $this->belongsTo(RefEducationLevel::class, 'further_education_level_id');
    }
}

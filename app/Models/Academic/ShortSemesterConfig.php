<?php

namespace App\Models\Academic;

use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-study-program Short Semester configuration (Konfigurasi Semester Pendek Tiap Prodi)
 * under SIM Akademik Perkuliahan > Semester Pendek > Konfigurasi Semester Pendek.
 */
class ShortSemesterConfig extends Model
{
    use LogsActivity;

    public const SCOPE_RETAKE_ONLY = 'retake_only';

    public const SCOPE_ALL_COURSES = 'all_courses';

    protected $table = 'short_semester_configs';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_open' => false,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'study_program_id',
        'is_open',
        'course_scope',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'study_program_id' => 'integer',
            'is_open' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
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
     * Enabled lecture systems and their configured tariffs for this study program.
     *
     * @return HasMany<ShortSemesterConfigSystem, $this>
     */
    public function systemRules(): HasMany
    {
        return $this->hasMany(ShortSemesterConfigSystem::class, 'short_semester_config_id')
            ->orderBy('lecture_system_id');
    }
}

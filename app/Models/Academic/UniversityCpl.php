<?php

namespace App\Models\Academic;

use App\Models\Reference\Faculty;
use App\Models\Reference\RefCurriculumYear;
use App\Services\Academic\UniversityProfileSyncService;
use App\Settings\CampusSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master General Learning Outcome (CPL Umum) scoped to a Curriculum Year and supporting
 * both University-level (faculty_id = null) and Faculty-level (faculty_id != null) CPLs,
 * synced with Manajemen Capaian > Manajemen CPL.
 */
class UniversityCpl extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'university_cpls';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'target_score' => 70.00,
        'is_active' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'curriculum_year',
        'faculty_id',
        'code',
        'description_id',
        'description_en',
        'target_score',
        'category',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'faculty_id' => 'integer',
            'target_score' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the optional faculty for faculty-level CPL Umum (null means University level).
     *
     * @return BelongsTo<Faculty, $this>
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class, 'faculty_id');
    }

    /**
     * Get the curriculum year master record owning this general CPL.
     *
     * @return BelongsTo<RefCurriculumYear, $this>
     */
    public function curriculumYearRecord(): BelongsTo
    {
        return $this->belongsTo(RefCurriculumYear::class, 'curriculum_year', 'year');
    }

    /**
     * Get study program CPLs mapped to this general CPL.
     *
     * @return HasMany<StudyProgramCpl, $this>
     */
    public function studyProgramCpls(): HasMany
    {
        return $this->hasMany(StudyProgramCpl::class, 'university_cpl_id');
    }

    /**
     * Resolve the display label for Tingkat CPL (Faculty name when faculty_id is set,
     * otherwise the configured University name).
     */
    public function getLevelLabelAttribute(): string
    {
        if ($this->faculty instanceof Faculty && filled($this->faculty->name)) {
            return (string) $this->faculty->name;
        }

        if ($this->faculty_id !== null) {
            $facultyName = Faculty::query()->whereKey($this->faculty_id)->value('name');

            if (filled($facultyName)) {
                return (string) $facultyName;
            }
        }

        $university = app(UniversityProfileSyncService::class)->resolveOrCreateProfile();
        $campusSettings = app(CampusSettings::class);

        return trim((string) ($university->name ?: $campusSettings->institution_name ?: __('academic.curriculum_management.outcome_management.cpl.map_modal.default_university')));
    }

    /**
     * Format target_score using Indonesian comma decimal notation (e.g. "70,00").
     */
    public function getFormattedTargetScoreAttribute(): string
    {
        return number_format((float) $this->target_score, 2, ',', '.');
    }
}

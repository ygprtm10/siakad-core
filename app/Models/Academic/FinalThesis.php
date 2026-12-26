<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefClassroom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student final thesis record backing SIM Akademik
 * Perkuliahan > Data Tugas Akhir > Daftar Tugas Akhir (list-ta).
 */
class FinalThesis extends Model
{
    use LogsActivity;

    public const TYPE_SKRIPSI = 'skripsi';

    public const TYPE_TUGAS_AKHIR = 'tugas_akhir';

    public const TYPE_TESIS = 'tesis';

    public const TYPE_DISERTASI = 'disertasi';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'final_theses';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'thesis_type' => self::TYPE_SKRIPSI,
        'status' => self::STATUS_ACTIVE,
        'is_rule_changed' => false,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'thesis_proposal_id',
        'thesis_type',
        'title',
        'title_en',
        'topic',
        'topic_en',
        'submission_date',
        'start_date',
        'end_date',
        'sk_date',
        'sk_number',
        'start_academic_period_id',
        'end_academic_period_id',
        'abstract',
        'final_file_path',
        'current_stage_name',
        'stage_snapshots',
        'stage_grades',
        'element_scores',
        'status',
        'is_rule_changed',
        'final_score',
        'grade_letter',
        'exam_requirements',
        'exam_date',
        'exam_start_time',
        'exam_end_time',
        'exam_room_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'thesis_proposal_id' => 'integer',
            'submission_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'sk_date' => 'date',
            'start_academic_period_id' => 'integer',
            'end_academic_period_id' => 'integer',
            'stage_snapshots' => 'array',
            'stage_grades' => 'array',
            'element_scores' => 'array',
            'is_rule_changed' => 'boolean',
            'final_score' => 'decimal:2',
            'exam_requirements' => 'array',
            'exam_date' => 'date',
            'exam_room_id' => 'integer',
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
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * @return BelongsTo<ThesisProposal, $this>
     */
    public function proposal(): BelongsTo
    {
        return $this->belongsTo(ThesisProposal::class, 'thesis_proposal_id');
    }

    /**
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function startAcademicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'start_academic_period_id');
    }

    /**
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function endAcademicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'end_academic_period_id');
    }

    /**
     * @return BelongsTo<RefClassroom, $this>
     */
    public function examRoom(): BelongsTo
    {
        return $this->belongsTo(RefClassroom::class, 'exam_room_id');
    }

    /**
     * Assigned thesis supervisors (Dosen Pembimbing) ordered by sort_order.
     *
     * @return HasMany<FinalThesisMember, $this>
     */
    public function advisors(): HasMany
    {
        return $this->hasMany(FinalThesisMember::class, 'final_thesis_id')
            ->where('role', FinalThesisMember::ROLE_SUPERVISOR)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Assigned thesis examiners (Dosen Penguji) ordered by sort_order.
     *
     * @return HasMany<FinalThesisMember, $this>
     */
    public function examiners(): HasMany
    {
        return $this->hasMany(FinalThesisMember::class, 'final_thesis_id')
            ->where('role', FinalThesisMember::ROLE_EXAMINER)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * All assigned thesis members (supervisors and examiners).
     *
     * @return HasMany<FinalThesisMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(FinalThesisMember::class, 'final_thesis_id')
            ->orderBy('role')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Thesis supervision sessions (Bimbingan Tugas Akhir) ordered by supervision number.
     *
     * @return HasMany<FinalThesisSupervision, $this>
     */
    public function supervisions(): HasMany
    {
        return $this->hasMany(FinalThesisSupervision::class, 'final_thesis_id')
            ->orderBy('supervision_number')
            ->orderBy('id');
    }

    /**
     * Per-thesis exam requirement upload & validation checks.
     *
     * @return HasMany<FinalThesisRequirementCheck, $this>
     */
    public function requirementChecks(): HasMany
    {
        return $this->hasMany(FinalThesisRequirementCheck::class, 'final_thesis_id');
    }

    /**
     * Final thesis exam schedule attempts ordered chronologically.
     *
     * @return HasMany<FinalThesisExam, $this>
     */
    public function exams(): HasMany
    {
        return $this->hasMany(FinalThesisExam::class, 'final_thesis_id')
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->orderBy('id');
    }

    /**
     * Per-stage grading compositions (evaluator weights, portions, and components).
     *
     * @return HasMany<FinalThesisStageComposition, $this>
     */
    public function stageCompositions(): HasMany
    {
        return $this->hasMany(FinalThesisStageComposition::class, 'final_thesis_id');
    }

    /**
     * Per-stage and per-exam lecturer scores.
     *
     * @return HasMany<FinalThesisStageScore, $this>
     */
    public function stageScores(): HasMany
    {
        return $this->hasMany(FinalThesisStageScore::class, 'final_thesis_id');
    }
}

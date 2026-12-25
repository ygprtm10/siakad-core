<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student thesis proposal record backing SIM Akademik
 * Perkuliahan > Proposal Tugas Akhir > Daftar Proposal (list-pengajuanta).
 */
class ThesisProposal extends Model
{
    use LogsActivity;

    public const TYPE_SKRIPSI = 'skripsi';

    public const TYPE_TUGAS_AKHIR = 'tugas_akhir';

    public const TYPE_TESIS = 'tesis';

    public const TYPE_DISERTASI = 'disertasi';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_REVISED = 'revised';

    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'thesis_proposals';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'thesis_type' => self::TYPE_SKRIPSI,
        'status' => self::STATUS_ACTIVE,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'thesis_type',
        'submission_date',
        'topic',
        'topic_en',
        'title',
        'title_en',
        'abstract',
        'status',
        'start_academic_period_id',
        'approved_by',
        'approved_at',
        'exam_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'submission_date' => 'date',
            'start_academic_period_id' => 'integer',
            'approved_by' => 'integer',
            'approved_at' => 'datetime',
            'exam_date' => 'date',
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
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function startAcademicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'start_academic_period_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return HasMany<ThesisProposalSupervisor, $this>
     */
    public function supervisors(): HasMany
    {
        return $this->hasMany(ThesisProposalSupervisor::class, 'thesis_proposal_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return HasMany<ThesisProposalSupervision, $this>
     */
    public function supervisions(): HasMany
    {
        return $this->hasMany(ThesisProposalSupervision::class, 'thesis_proposal_id')
            ->orderBy('supervision_number')
            ->orderBy('id');
    }

    /**
     * @return HasMany<ThesisProposalRequirementCheck, $this>
     */
    public function requirementChecks(): HasMany
    {
        return $this->hasMany(ThesisProposalRequirementCheck::class, 'thesis_proposal_id');
    }

    /**
     * @return HasMany<ThesisProposalExam, $this>
     */
    public function exams(): HasMany
    {
        return $this->hasMany(ThesisProposalExam::class, 'thesis_proposal_id')
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->orderBy('id');
    }

    /**
     * @return HasMany<ThesisProposalScore, $this>
     */
    public function scores(): HasMany
    {
        return $this->hasMany(ThesisProposalScore::class, 'thesis_proposal_id');
    }
}

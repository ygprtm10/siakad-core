<?php

namespace App\Models\Admission;

use App\Enums\ProgramRecommendationStatus;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-choice program recommendation record matching SEVIMA's PIL 1, 2, 3 rows in Rekomendasi Prodi.
 */
class AdmissionApplicantChoice extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_applicant_choices';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'admission_applicant_id',
        'choice_number',
        'ref_study_program_id',
        'final_score',
        'recommendation_status',
        'is_reserve',
        'is_validated',
        'is_email_sent',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'choice_number' => 'integer',
            'final_score' => 'decimal:2',
            'recommendation_status' => ProgramRecommendationStatus::class,
            'is_reserve' => 'boolean',
            'is_validated' => 'boolean',
            'is_email_sent' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for applicant program choices.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('admission')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the parent admission applicant.
     *
     * @return BelongsTo<Applicant, $this>
     */
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class, 'admission_applicant_id');
    }

    /**
     * Get the chosen study program.
     *
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class, 'ref_study_program_id')->withoutUnitScope();
    }

    /**
     * Format study program display label (e.g. "S1 - Manajemen").
     */
    public function getFormattedProgramNameAttribute(): string
    {
        $program = $this->studyProgram;

        if ($program === null) {
            return '-';
        }

        return filled($program->degree_level)
            ? sprintf('%s - %s', $program->degree_level, $program->name)
            : (string) $program->name;
    }

    /**
     * Resolve the applicant's first non-empty exam number from their selection stage records.
     */
    public function getExamNumberAttribute(): string
    {
        $selections = $this->applicant?->applicantSelections;

        if ($selections === null || $selections->isEmpty()) {
            return '-';
        }

        $withExamNumber = $selections->first(
            static fn (AdmissionApplicantSelection $item): bool => filled($item->exam_number),
        );

        return $withExamNumber !== null ? (string) $withExamNumber->exam_number : '-';
    }

    /**
     * Build a compact human-readable selection summary across the applicant's selection stages.
     */
    public function getSelectionSummaryAttribute(): string
    {
        $selections = $this->applicant?->applicantSelections;

        if ($selections === null || $selections->isEmpty()) {
            return '-';
        }

        $parts = [];

        foreach ($selections as $item) {
            $code = $item->selectionType?->code ?? $item->selectionType?->name ?? 'SEL';
            $scoreLabel = $item->score !== null ? number_format((float) $item->score, 1, ',', '.') : '-';
            $parts[] = sprintf('%s: %s', $code, $scoreLabel);
        }

        return $parts !== [] ? implode(' | ', $parts) : '-';
    }
}

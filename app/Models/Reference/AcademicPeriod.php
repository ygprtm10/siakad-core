<?php

namespace App\Models\Reference;

use App\Enums\SemesterType;
use App\Models\Academic\Lecturer;
use App\Models\Academic\ServiceQuestionnaire;
use App\Services\Reference\AcademicPeriodService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for academic periods (semesters).
 */
class AcademicPeriod extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_academic_periods';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'short_name',
        'academic_year',
        'semester_type',
        'start_date',
        'end_date',
        'lecture_start_date',
        'lecture_end_date',
        'midterm_start_date',
        'midterm_end_date',
        'final_exam_start_date',
        'final_exam_end_date',
        'exam_chairperson_id',
        'meeting_count',
        'min_attendance_percent',
        'service_questionnaire_id',
        'study_plan_start_at',
        'study_plan_end_at',
        'grading_end_at',
        'is_active',
        'feeder_id',
        'feeder_synced_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'semester_type' => SemesterType::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'lecture_start_date' => 'date',
            'lecture_end_date' => 'date',
            'midterm_start_date' => 'date',
            'midterm_end_date' => 'date',
            'final_exam_start_date' => 'date',
            'final_exam_end_date' => 'date',
            'meeting_count' => 'integer',
            'min_attendance_percent' => 'decimal:2',
            'service_questionnaire_id' => 'integer',
            'study_plan_start_at' => 'datetime',
            'study_plan_end_at' => 'datetime',
            'grading_end_at' => 'datetime',
            'is_active' => 'boolean',
            'feeder_synced_at' => 'datetime',
        ];
    }

    /**
     * Keep legacy start_date/end_date synchronized with lecture_start_date/lecture_end_date
     * so downstream Feeder/BridgeFeeder integrations remain fully compatible.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $period): void {
            if ($period->isDirty('lecture_start_date')) {
                $period->start_date = $period->lecture_start_date;
            } elseif ($period->isDirty('start_date') && $period->lecture_start_date === null) {
                $period->lecture_start_date = $period->start_date;
            }

            if ($period->isDirty('lecture_end_date')) {
                $period->end_date = $period->lecture_end_date;
            } elseif ($period->isDirty('end_date') && $period->lecture_end_date === null) {
                $period->lecture_end_date = $period->end_date;
            }

            if (blank($period->short_name) && filled($period->code)) {
                $period->short_name = $period->code;
            }
        });
    }

    /**
     * Configure activity logging options for academic periods.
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
     * Scope query to only the currently active academic period.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the lecturer assigned as the examination chairperson for this period.
     *
     * @return BelongsTo<Lecturer, $this>
     */
    public function examChairperson(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class, 'exam_chairperson_id')->withoutUnitScope();
    }

    /**
     * Get the service questionnaire assigned to this academic period.
     *
     * @return BelongsTo<ServiceQuestionnaire, $this>
     */
    public function serviceQuestionnaire(): BelongsTo
    {
        return $this->belongsTo(ServiceQuestionnaire::class, 'service_questionnaire_id');
    }

    /**
     * Get per-study-program lecture date override rows for this period.
     *
     * @return HasMany<RefAcademicPeriodStudyProgram, $this>
     */
    public function studyProgramDates(): HasMany
    {
        return $this->hasMany(RefAcademicPeriodStudyProgram::class, 'ref_academic_period_id');
    }

    /**
     * Activate this academic period atomically, deactivating all other periods.
     */
    public function activate(): void
    {
        app(AcademicPeriodService::class)->activate($this);
    }

    /**
     * Build selectable academic year options ordered latest first (e.g. 2030/2031 .. 1990/1991).
     *
     * @return array<string, string>
     */
    public static function academicYearOptions(): array
    {
        $options = [];

        for ($year = 2030; $year >= 1990; $year--) {
            $label = sprintf('%d/%d', $year, $year + 1);
            $options[$label] = $label;
        }

        return $options;
    }

    /**
     * Compute the 5-digit SEVIMA/Neo Feeder period code from academic year and semester type.
     */
    public static function buildPeriodCode(?string $academicYear, int|string|SemesterType|null $semesterType): ?string
    {
        if (blank($academicYear) || blank($semesterType)) {
            return null;
        }

        $startYear = substr(trim((string) $academicYear), 0, 4);
        $semesterDigit = $semesterType instanceof SemesterType
            ? (string) $semesterType->value
            : (string) $semesterType;

        if (! ctype_digit($startYear) || strlen($startYear) !== 4 || ! in_array($semesterDigit, ['1', '2', '3'], true)) {
            return null;
        }

        return $startYear.$semesterDigit;
    }

    /**
     * Build a default period display name (e.g. "2026 Ganjil") from academic year and semester type.
     */
    public static function buildDefaultPeriodName(?string $academicYear, int|string|SemesterType|null $semesterType): ?string
    {
        if (blank($academicYear) || blank($semesterType)) {
            return null;
        }

        $startYear = substr(trim((string) $academicYear), 0, 4);

        if (! ctype_digit($startYear) || strlen($startYear) !== 4) {
            return null;
        }

        $enum = $semesterType instanceof SemesterType
            ? $semesterType
            : SemesterType::tryFrom((int) $semesterType);

        if (! $enum instanceof SemesterType) {
            return null;
        }

        return sprintf('%s %s', $startYear, $enum->getLabel());
    }

    /**
     * Format a date value using the active application locale (short or full month name).
     */
    public static function formatLocalizedDate(CarbonInterface|string|null $date, bool $fullMonth = false): ?string
    {
        if (blank($date)) {
            return null;
        }

        $carbon = $date instanceof CarbonInterface
            ? $date->copy()
            : Carbon::parse((string) $date);

        $format = $fullMonth ? 'j F Y' : 'j M Y';

        return $carbon->locale(app()->getLocale())->translatedFormat($format);
    }

    /**
     * Format the minimum attendance percentage cleanly without trailing zeroes.
     */
    public function getFormattedMinAttendancePercentAttribute(): ?string
    {
        if ($this->min_attendance_percent === null) {
            return null;
        }

        $formatted = rtrim(rtrim(number_format((float) $this->min_attendance_percent, 2, '.', ''), '0'), '.');

        return $formatted.'%';
    }
}

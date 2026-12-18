<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-period operational academic settings for every hierarchy node
 * (university, faculty, and study program) in SIM Akademik Setting > Setting Prodi.
 */
class AcademicUnitSetting extends Model
{
    use LogsActivity;

    public const UNIT_TYPE_UNIVERSITY = 'university';

    public const UNIT_TYPE_FACULTY = 'faculty';

    public const UNIT_TYPE_STUDY_PROGRAM = 'study_program';

    /**
     * Supported hierarchy unit types for academic unit settings.
     *
     * @var list<string>
     */
    public const UNIT_TYPES = [
        self::UNIT_TYPE_UNIVERSITY,
        self::UNIT_TYPE_FACULTY,
        self::UNIT_TYPE_STUDY_PROGRAM,
    ];

    /**
     * Explicit allowlist of the 8 toggleable matrix checkbox columns on the Setting Prodi list page.
     *
     * @var list<string>
     */
    public const MATRIX_FLAG_COLUMNS = [
        'is_biodata_edit_open',
        'is_krs_open',
        'is_krs_validation_open',
        'is_krs_print_open',
        'is_khs_open',
        'is_grading_open',
        'is_questionnaire_open',
        'can_lecturer_generate_meetings',
    ];

    /**
     * Explicit list of configurable setting columns shared across hierarchy nodes.
     *
     * @var list<string>
     */
    public const CASCADE_SETTING_COLUMNS = [
        'is_krs_open',
        'krs_start_date',
        'krs_end_date',
        'krs_print_date',
        'is_krs_validation_open',
        'krs_validation_start_date',
        'krs_validation_end_date',
        'show_lecturer_on_krs',
        'is_krs_print_open',
        'is_khs_open',
        'khs_start_date',
        'khs_end_date',
        'khs_print_date',
        'is_grading_open',
        'can_lecturer_edit_grade_weight',
        'grading_start_date',
        'grading_end_date',
        'is_midterm_card_print_open',
        'midterm_card_start_date',
        'midterm_card_end_date',
        'midterm_card_print_date',
        'midterm_min_attendance_percent',
        'final_exam_min_attendance_percent',
        'is_final_exam_card_print_open',
        'final_exam_card_start_date',
        'final_exam_card_end_date',
        'final_exam_card_print_date',
        'is_biodata_edit_open',
        'is_questionnaire_open',
        'questionnaire_start_date',
        'questionnaire_end_date',
        'can_lecturer_generate_meetings',
        'meeting_count',
        'lecturer_attendance_change_limit_days',
        'is_class_leader_setting_open',
    ];

    /**
     * Paired start/end date columns that must enforce end_date >= start_date when both are filled.
     *
     * @var array<string, array{start: string, end: string}>
     */
    public const DATE_RANGE_PAIRS = [
        'krs' => ['start' => 'krs_start_date', 'end' => 'krs_end_date'],
        'krs_validation' => ['start' => 'krs_validation_start_date', 'end' => 'krs_validation_end_date'],
        'khs' => ['start' => 'khs_start_date', 'end' => 'khs_end_date'],
        'grading' => ['start' => 'grading_start_date', 'end' => 'grading_end_date'],
        'midterm_card' => ['start' => 'midterm_card_start_date', 'end' => 'midterm_card_end_date'],
        'final_exam_card' => ['start' => 'final_exam_card_start_date', 'end' => 'final_exam_card_end_date'],
        'questionnaire' => ['start' => 'questionnaire_start_date', 'end' => 'questionnaire_end_date'],
    ];

    /**
     * The table associated with the model.
     */
    protected $table = 'academic_unit_settings';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_academic_period_id',
        'unit_type',
        'unit_id',
        'sort_order',
        'new_student_curriculum_year',
        'is_krs_open',
        'krs_start_date',
        'krs_end_date',
        'krs_print_date',
        'is_krs_validation_open',
        'krs_validation_start_date',
        'krs_validation_end_date',
        'show_lecturer_on_krs',
        'is_krs_print_open',
        'is_khs_open',
        'khs_start_date',
        'khs_end_date',
        'khs_print_date',
        'is_grading_open',
        'can_lecturer_edit_grade_weight',
        'grading_start_date',
        'grading_end_date',
        'is_midterm_card_print_open',
        'midterm_card_start_date',
        'midterm_card_end_date',
        'midterm_card_print_date',
        'midterm_min_attendance_percent',
        'final_exam_min_attendance_percent',
        'is_final_exam_card_print_open',
        'final_exam_card_start_date',
        'final_exam_card_end_date',
        'final_exam_card_print_date',
        'is_biodata_edit_open',
        'is_questionnaire_open',
        'questionnaire_start_date',
        'questionnaire_end_date',
        'can_lecturer_generate_meetings',
        'meeting_count',
        'lecturer_attendance_change_limit_days',
        'is_class_leader_setting_open',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ref_academic_period_id' => 'integer',
            'unit_id' => 'integer',
            'sort_order' => 'integer',
            'new_student_curriculum_year' => 'integer',
            'is_krs_open' => 'boolean',
            'krs_start_date' => 'date',
            'krs_end_date' => 'date',
            'krs_print_date' => 'date',
            'is_krs_validation_open' => 'boolean',
            'krs_validation_start_date' => 'date',
            'krs_validation_end_date' => 'date',
            'show_lecturer_on_krs' => 'boolean',
            'is_krs_print_open' => 'boolean',
            'is_khs_open' => 'boolean',
            'khs_start_date' => 'date',
            'khs_end_date' => 'date',
            'khs_print_date' => 'date',
            'is_grading_open' => 'boolean',
            'can_lecturer_edit_grade_weight' => 'boolean',
            'grading_start_date' => 'date',
            'grading_end_date' => 'date',
            'is_midterm_card_print_open' => 'boolean',
            'midterm_card_start_date' => 'date',
            'midterm_card_end_date' => 'date',
            'midterm_card_print_date' => 'date',
            'midterm_min_attendance_percent' => 'integer',
            'final_exam_min_attendance_percent' => 'integer',
            'is_final_exam_card_print_open' => 'boolean',
            'final_exam_card_start_date' => 'date',
            'final_exam_card_end_date' => 'date',
            'final_exam_card_print_date' => 'date',
            'is_biodata_edit_open' => 'boolean',
            'is_questionnaire_open' => 'boolean',
            'questionnaire_start_date' => 'date',
            'questionnaire_end_date' => 'date',
            'can_lecturer_generate_meetings' => 'boolean',
            'meeting_count' => 'integer',
            'lecturer_attendance_change_limit_days' => 'integer',
            'is_class_leader_setting_open' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for academic unit settings.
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
     * Get the academic period associated with this unit setting.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * Determine whether this setting belongs to a study program node.
     */
    public function isStudyProgram(): bool
    {
        return $this->unit_type === self::UNIT_TYPE_STUDY_PROGRAM;
    }

    /**
     * Build baseline default values for a newly initialized setting row.
     *
     * @return array<string, mixed>
     */
    public static function baselineDefaults(?int $meetingCount = null, ?int $minAttendancePercent = null): array
    {
        return [
            'is_krs_open' => false,
            'krs_start_date' => null,
            'krs_end_date' => null,
            'krs_print_date' => null,
            'is_krs_validation_open' => false,
            'krs_validation_start_date' => null,
            'krs_validation_end_date' => null,
            'show_lecturer_on_krs' => false,
            'is_krs_print_open' => true,
            'is_khs_open' => false,
            'khs_start_date' => null,
            'khs_end_date' => null,
            'khs_print_date' => null,
            'is_grading_open' => true,
            'can_lecturer_edit_grade_weight' => false,
            'grading_start_date' => null,
            'grading_end_date' => null,
            'is_midterm_card_print_open' => false,
            'midterm_card_start_date' => null,
            'midterm_card_end_date' => null,
            'midterm_card_print_date' => null,
            'midterm_min_attendance_percent' => $minAttendancePercent ?? 50,
            'final_exam_min_attendance_percent' => $minAttendancePercent ?? 15,
            'is_final_exam_card_print_open' => false,
            'final_exam_card_start_date' => null,
            'final_exam_card_end_date' => null,
            'final_exam_card_print_date' => null,
            'is_biodata_edit_open' => true,
            'is_questionnaire_open' => false,
            'questionnaire_start_date' => null,
            'questionnaire_end_date' => null,
            'can_lecturer_generate_meetings' => false,
            'meeting_count' => $meetingCount ?? 16,
            'lecturer_attendance_change_limit_days' => null,
            'is_class_leader_setting_open' => false,
        ];
    }

    /**
     * Extract all cascadeable attribute values from this setting row.
     *
     * @return array<string, mixed>
     */
    public function toCascadeAttributes(): array
    {
        $values = [];

        foreach (self::CASCADE_SETTING_COLUMNS as $column) {
            $value = $this->getAttribute($column);

            if ($value instanceof \Carbon\CarbonInterface) {
                $value = $value->toDateString();
            }

            $values[$column] = $value;
        }

        return $values;
    }
}

<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-column singleton application settings record (id = 1) for SIM Akademik
 * Setting > Setting Aplikasi (ms-settingapk/detail).
 */
class AcademicAppSetting extends Model
{
    use LogsActivity;

    public const POLICY_BEST = 'best';

    public const POLICY_LATEST = 'latest';

    /**
     * Supported transcript grade policy values.
     *
     * @var list<string>
     */
    public const TRANSCRIPT_GRADE_POLICIES = [
        self::POLICY_BEST,
        self::POLICY_LATEST,
    ];

    /**
     * Default singleton attributes used when creating row id = 1.
     *
     * @var array<string, mixed>
     */
    public const DEFAULT_ATTRIBUTES = [
        'require_biodata_before_krs' => true,
        'show_thesis_grade_composition' => false,
        'lock_attendance_on_arrears' => false,
        'lock_lecture_schedule_edit' => true,
        'hide_thesis_exam_notes_between_examiners' => true,
        'auto_lecturer_attendance' => true,
        'allow_substitute_lecturer_attendance' => false,
        'transcript_grade_policy' => self::POLICY_BEST,
        'show_temp_transcript_number' => false,
        'show_student_points_in_graduation' => false,
        'ktm_front_bg_path' => null,
        'ktm_back_bg_path' => null,
    ];

    /**
     * The table associated with the model.
     */
    protected $table = 'academic_app_settings';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id',
        'require_biodata_before_krs',
        'show_thesis_grade_composition',
        'lock_attendance_on_arrears',
        'lock_lecture_schedule_edit',
        'hide_thesis_exam_notes_between_examiners',
        'auto_lecturer_attendance',
        'allow_substitute_lecturer_attendance',
        'transcript_grade_policy',
        'show_temp_transcript_number',
        'show_student_points_in_graduation',
        'ktm_front_bg_path',
        'ktm_back_bg_path',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'require_biodata_before_krs' => 'boolean',
            'show_thesis_grade_composition' => 'boolean',
            'lock_attendance_on_arrears' => 'boolean',
            'lock_lecture_schedule_edit' => 'boolean',
            'hide_thesis_exam_notes_between_examiners' => 'boolean',
            'auto_lecturer_attendance' => 'boolean',
            'allow_substitute_lecturer_attendance' => 'boolean',
            'show_temp_transcript_number' => 'boolean',
            'show_student_points_in_graduation' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for application settings changes.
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
     * Return the singleton academic application settings row (id = 1), creating it if absent.
     */
    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            self::DEFAULT_ATTRIBUTES,
        );
    }

    /**
     * Return localized select options for the transcript grade policy dropdown.
     *
     * @return array<string, string>
     */
    public static function transcriptGradePolicyOptions(): array
    {
        return [
            self::POLICY_BEST => __('academic.app_settings.transcript_policies.best'),
            self::POLICY_LATEST => __('academic.app_settings.transcript_policies.latest'),
        ];
    }
}

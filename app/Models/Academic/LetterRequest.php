<?php

namespace App\Models\Academic;

use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\LetterTemplateService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Academic correspondence request record managed under SIM Akademik Portal > Pengajuan Surat
 * (SEVIMA list-pengajuansurat / data-pengajuansurat).
 */
class LetterRequest extends Model
{
    use LogsActivity;

    public const ROLE_STUDENT = 'student';

    public const ROLE_LECTURER = 'lecturer';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_REJECTED = 'rejected';

    public const UNIT_TYPE_UNIVERSITY = LetterTemplate::UNIT_TYPE_UNIVERSITY;

    public const UNIT_TYPE_FACULTY = LetterTemplate::UNIT_TYPE_FACULTY;

    public const UNIT_TYPE_STUDY_PROGRAM = LetterTemplate::UNIT_TYPE_STUDY_PROGRAM;

    /**
     * Supported applicant role values.
     *
     * @var list<string>
     */
    public const APPLICANT_ROLES = [
        self::ROLE_STUDENT,
        self::ROLE_LECTURER,
    ];

    /**
     * Supported request workflow status values.
     *
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_PROCESSING,
        self::STATUS_COMPLETED,
        self::STATUS_REJECTED,
    ];

    /**
     * The table associated with the model.
     */
    protected $table = 'letter_requests';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'letter_type' => LetterTemplate::PAGE_ACTIVE_STUDENT_LETTER,
        'applicant_role' => self::ROLE_STUDENT,
        'unit_type' => self::UNIT_TYPE_UNIVERSITY,
        'is_validated' => false,
        'status' => self::STATUS_PROCESSING,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_academic_period_id',
        'letter_template_id',
        'letter_type',
        'applicant_role',
        'student_id',
        'employee_id',
        'applicant_code',
        'applicant_name',
        'unit_type',
        'unit_id',
        'submitted_at',
        'estimated_completion',
        'letter_number',
        'is_validated',
        'validated_at',
        'validated_by',
        'status',
        'completed_at',
        'applicant_notes',
        'admin_notes',
        'attachment_path',
        'attachment_original_filename',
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
            'letter_template_id' => 'integer',
            'student_id' => 'integer',
            'employee_id' => 'integer',
            'unit_id' => 'integer',
            'submitted_at' => 'datetime',
            'estimated_completion' => 'date',
            'is_validated' => 'boolean',
            'validated_at' => 'datetime',
            'validated_by' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Clean up replaced or deleted public-disk attachments automatically.
     */
    protected static function booted(): void
    {
        static::updating(static function (self $request): void {
            if ($request->isDirty('attachment_path')) {
                self::deletePublicFile($request->getOriginal('attachment_path'));
            }
        });

        static::deleted(static function (self $request): void {
            self::deletePublicFile($request->attachment_path);
        });
    }

    /**
     * Configure activity logging options for letter requests.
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
     * Get the academic period associated with this letter request.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * Get the configured letter template linked to this request, if any.
     *
     * @return BelongsTo<LetterTemplate, $this>
     */
    public function letterTemplate(): BelongsTo
    {
        return $this->belongsTo(LetterTemplate::class, 'letter_template_id');
    }

    /**
     * Get the linked student applicant, if any.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * Get the linked employee/lecturer applicant, if any.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id')->withoutUnitScope();
    }

    /**
     * Get the user who validated and issued the letter number, if any.
     *
     * @return BelongsTo<User, $this>
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    /**
     * Resolve the display code (NIM/NIP) from the linked applicant or snapshot fallback.
     */
    public function getApplicantCodeDisplayAttribute(): string
    {
        if ($this->applicant_role === self::ROLE_STUDENT && $this->student instanceof Student && filled($this->student->nim)) {
            return (string) $this->student->nim;
        }

        if ($this->applicant_role === self::ROLE_LECTURER && $this->employee instanceof Employee) {
            $employeeCode = $this->employee->nip ?: $this->employee->nidn;

            if (filled($employeeCode)) {
                return (string) $employeeCode;
            }
        }

        return filled($this->applicant_code) ? (string) $this->applicant_code : '-';
    }

    /**
     * Resolve the display name from the linked applicant or snapshot fallback.
     */
    public function getApplicantNameDisplayAttribute(): string
    {
        if ($this->applicant_role === self::ROLE_STUDENT && $this->student instanceof Student && filled($this->student->full_name)) {
            return (string) $this->student->full_name;
        }

        if ($this->applicant_role === self::ROLE_LECTURER && $this->employee instanceof Employee && filled($this->employee->full_name_with_titles)) {
            return (string) $this->employee->full_name_with_titles;
        }

        return filled($this->applicant_name) ? (string) $this->applicant_name : '-';
    }

    /**
     * Resolve the human-readable University / Faculty / Study Program label dynamically.
     */
    public function getUnitLabelAttribute(): string
    {
        if (blank($this->unit_type) || $this->unit_id === null) {
            return '-';
        }

        return app(LetterTemplateService::class)->resolveUnitLabel(
            (string) $this->unit_type,
            (int) $this->unit_id,
        );
    }

    /**
     * Resolve the localized letter type display label.
     */
    public function getLetterTypeLabelAttribute(): string
    {
        $options = LetterTemplate::pageFileOptions();

        if (filled($this->letter_type) && isset($options[(string) $this->letter_type])) {
            return $options[(string) $this->letter_type];
        }

        if ($this->letterTemplate instanceof LetterTemplate) {
            return $this->letterTemplate->page_file_label;
        }

        return filled($this->letter_type) ? (string) $this->letter_type : '-';
    }

    /**
     * Return localized applicant role options.
     *
     * @return array<string, string>
     */
    public static function applicantRoleOptions(): array
    {
        return [
            self::ROLE_STUDENT => __('academic.letter_requests.roles.student'),
            self::ROLE_LECTURER => __('academic.letter_requests.roles.lecturer'),
        ];
    }

    /**
     * Return localized request workflow status options.
     *
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_PROCESSING => __('academic.letter_requests.statuses.processing'),
            self::STATUS_COMPLETED => __('academic.letter_requests.statuses.completed'),
            self::STATUS_REJECTED => __('academic.letter_requests.statuses.rejected'),
        ];
    }

    /**
     * Resolve Filament badge color for a request status value.
     */
    public static function statusColor(?string $status): string
    {
        return match ($status) {
            self::STATUS_COMPLETED => 'success',
            self::STATUS_REJECTED => 'danger',
            default => 'warning',
        };
    }

    /**
     * Safely delete a file path from the public disk when present.
     */
    private static function deletePublicFile(mixed $path): void
    {
        $normalized = is_string($path) ? trim($path) : '';

        if ($normalized !== '' && Storage::disk('public')->exists($normalized)) {
            Storage::disk('public')->delete($normalized);
        }
    }
}

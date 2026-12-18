<?php

namespace App\Models\Academic;

use App\Models\Reference\RefEmployeeType;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Institutional broadcast record managed under SIM Akademik Portal > Broadcast
 * (SEVIMA list-broadcast / data-broadcast).
 */
class Broadcast extends Model
{
    use LogsActivity;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_QUEUED = 'queued';

    public const STATUS_SENT = 'sent';

    public const ROLE_STUDENT = 'student';

    public const ROLE_LECTURER = 'lecturer';

    public const ROLE_STAFF = 'staff';

    /**
     * Supported broadcast delivery status values.
     *
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_QUEUED,
        self::STATUS_SENT,
    ];

    /**
     * Supported recipient audience roles.
     *
     * @var list<string>
     */
    public const RECIPIENT_ROLES = [
        self::ROLE_STUDENT,
        self::ROLE_LECTURER,
        self::ROLE_STAFF,
    ];

    /**
     * The table associated with the model.
     */
    protected $table = 'broadcasts';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'send_email' => false,
        'total_recipients' => 0,
        'status' => self::STATUS_DRAFT,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'created_by',
        'title',
        'content',
        'send_email',
        'recipient_roles',
        'total_recipients',
        'status',
        'sent_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_by' => 'integer',
            'send_email' => 'boolean',
            'recipient_roles' => 'array',
            'total_recipients' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options for broadcasts.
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
     * Get the user who created this broadcast record.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Return localized status options.
     *
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_DRAFT => __('academic.broadcasts.statuses.draft'),
            self::STATUS_QUEUED => __('academic.broadcasts.statuses.queued'),
            self::STATUS_SENT => __('academic.broadcasts.statuses.sent'),
        ];
    }

    /**
     * Resolve Filament badge color for a broadcast status value.
     */
    public static function statusColor(?string $status): string
    {
        return match ($status) {
            self::STATUS_QUEUED => 'warning',
            self::STATUS_SENT => 'success',
            default => 'gray',
        };
    }

    /**
     * Return localized recipient role options.
     *
     * @return array<string, string>
     */
    public static function recipientRoleOptions(): array
    {
        return [
            self::ROLE_STUDENT => __('academic.broadcasts.recipient_roles.student'),
            self::ROLE_LECTURER => __('academic.broadcasts.recipient_roles.lecturer'),
            self::ROLE_STAFF => __('academic.broadcasts.recipient_roles.staff'),
        ];
    }

    /**
     * Compute the dynamic recipient count from students and employees tables for selected roles.
     *
     * @param  array<int, string>|null  $roles
     */
    public static function calculateRecipientCount(?array $roles): int
    {
        $selected = array_values(array_unique(array_filter(
            is_array($roles) ? $roles : [],
            static fn (mixed $role): bool => is_string($role) && in_array($role, self::RECIPIENT_ROLES, true),
        )));

        if ($selected === []) {
            return 0;
        }

        $total = 0;

        if (in_array(self::ROLE_STUDENT, $selected, true) && Schema::hasTable('academic_students')) {
            $total += Student::query()->withoutUnitScope()->count();
        }

        $includeLecturers = in_array(self::ROLE_LECTURER, $selected, true);
        $includeStaff = in_array(self::ROLE_STAFF, $selected, true);

        if (($includeLecturers || $includeStaff) && Schema::hasTable('academic_lecturers')) {
            if ($includeLecturers && $includeStaff) {
                $total += Employee::query()->withoutUnitScope()->count();
            } elseif ($includeLecturers) {
                $total += Employee::query()
                    ->withoutUnitScope()
                    ->where(static function (Builder $query): void {
                        $query->whereNull('employee_type_id')
                            ->orWhereHas('employeeType', static function (Builder $typeQuery): void {
                                $typeQuery->where('position_type', RefEmployeeType::POSITION_TYPE_LECTURER);
                            });
                    })
                    ->count();
            } else {
                $total += Employee::query()
                    ->withoutUnitScope()
                    ->whereHas('employeeType', static function (Builder $typeQuery): void {
                        $typeQuery->where('position_type', RefEmployeeType::POSITION_TYPE_STAFF);
                    })
                    ->count();
            }
        }

        return $total;
    }
}

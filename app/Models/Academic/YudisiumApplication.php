<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student yudisium application and document verification record backing
 * SIM Akademik Perkuliahan > Data Yudisium > Validasi Pengajuan Yudisium.
 */
class YudisiumApplication extends Model
{
    use LogsActivity;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING_VERIFICATION = 'pending_verification';

    public const STATUS_NEEDS_REVISION = 'needs_revision';

    public const STATUS_APPROVED = 'approved';

    protected $table = 'yudisium_applications';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'verification_status' => self::STATUS_DRAFT,
        'is_participant' => false,
        'is_eligible_snapshot' => false,
        'ktp_verification_status' => self::STATUS_DRAFT,
        'photo_verification_status' => self::STATUS_DRAFT,
        'is_diploma_collected' => false,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'yudisium_period_id',
        'yudisium_decree_id',
        'verification_status',
        'is_participant',
        'is_eligible_snapshot',
        'registered_at',
        'approved_at',
        'approved_by',
        'ktp_file_path',
        'ktp_verification_status',
        'ktp_updated_at',
        'photo_file_path',
        'photo_verification_status',
        'photo_updated_at',
        'sk_number',
        'sk_date',
        'graduation_date',
        'diploma_number',
        'diploma_date',
        'transcript_number',
        'transcript_date',
        'pisn_number',
        'is_diploma_collected',
        'diploma_collected_at',
        'skpi_number',
        'skpi_date',
        'graduation_predicate',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'yudisium_period_id' => 'integer',
            'yudisium_decree_id' => 'integer',
            'is_participant' => 'boolean',
            'is_eligible_snapshot' => 'boolean',
            'registered_at' => 'datetime',
            'approved_at' => 'datetime',
            'approved_by' => 'integer',
            'ktp_updated_at' => 'datetime',
            'photo_updated_at' => 'datetime',
            'sk_date' => 'date',
            'graduation_date' => 'date',
            'diploma_date' => 'date',
            'transcript_date' => 'date',
            'is_diploma_collected' => 'boolean',
            'diploma_collected_at' => 'date',
            'skpi_date' => 'date',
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
     * @return BelongsTo<YudisiumPeriod, $this>
     */
    public function yudisiumPeriod(): BelongsTo
    {
        return $this->belongsTo(YudisiumPeriod::class, 'yudisium_period_id');
    }

    /**
     * @return BelongsTo<YudisiumDecree, $this>
     */
    public function decree(): BelongsTo
    {
        return $this->belongsTo(YudisiumDecree::class, 'yudisium_decree_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return HasMany<YudisiumApplicationDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(YudisiumApplicationDocument::class, 'yudisium_application_id');
    }

    /**
     * @return HasMany<YudisiumApplicationHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(YudisiumApplicationHistory::class, 'yudisium_application_id')
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');
    }
}

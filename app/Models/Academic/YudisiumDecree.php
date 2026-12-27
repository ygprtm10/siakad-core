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
 * Yudisium decree (SK Yudisium) record backing
 * SIM Akademik Perkuliahan > Data Yudisium > Penetapan Yudisium.
 */
class YudisiumDecree extends Model
{
    use LogsActivity;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_FINALIZED = 'finalized';

    protected $table = 'yudisium_decrees';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => self::STATUS_DRAFT,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'decree_number',
        'yudisium_period_id',
        'ref_academic_period_id',
        'decree_date',
        'ceremony_date',
        'status',
        'finalized_by',
        'finalized_at',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'yudisium_period_id' => 'integer',
            'ref_academic_period_id' => 'integer',
            'decree_date' => 'date',
            'ceremony_date' => 'date',
            'finalized_by' => 'integer',
            'finalized_at' => 'datetime',
            'created_by' => 'integer',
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
     * @return BelongsTo<YudisiumPeriod, $this>
     */
    public function yudisiumPeriod(): BelongsTo
    {
        return $this->belongsTo(YudisiumPeriod::class, 'yudisium_period_id');
    }

    /**
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'ref_academic_period_id');
    }

    /**
     * @return HasMany<YudisiumApplication, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(YudisiumApplication::class, 'yudisium_decree_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function finalizedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

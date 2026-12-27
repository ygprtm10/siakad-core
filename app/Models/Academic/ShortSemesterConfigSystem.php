<?php

namespace App\Models\Academic;

use App\Models\Reference\RefLearningSystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-lecture-system enablement & tariff rule for ShortSemesterConfig.
 */
class ShortSemesterConfigSystem extends Model
{
    use LogsActivity;

    protected $table = 'short_semester_config_systems';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'short_semester_config_id',
        'lecture_system_id',
        'tariff_amount',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'short_semester_config_id' => 'integer',
            'lecture_system_id' => 'integer',
            'tariff_amount' => 'decimal:2',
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
     * @return BelongsTo<ShortSemesterConfig, $this>
     */
    public function config(): BelongsTo
    {
        return $this->belongsTo(ShortSemesterConfig::class, 'short_semester_config_id');
    }

    /**
     * @return BelongsTo<RefLearningSystem, $this>
     */
    public function lectureSystem(): BelongsTo
    {
        return $this->belongsTo(RefLearningSystem::class, 'lecture_system_id');
    }
}

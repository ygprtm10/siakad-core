<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Per-requirement uploaded file, verification status, and revision notes
 * belonging to a YudisiumApplication.
 */
class YudisiumApplicationDocument extends Model
{
    use LogsActivity;

    protected $table = 'yudisium_application_documents';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'verification_status' => YudisiumApplication::STATUS_DRAFT,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'yudisium_application_id',
        'yudisium_requirement_id',
        'file_path',
        'original_filename',
        'file_updated_at',
        'verification_status',
        'revision_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'yudisium_application_id' => 'integer',
            'yudisium_requirement_id' => 'integer',
            'file_updated_at' => 'datetime',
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
     * @return BelongsTo<YudisiumApplication, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(YudisiumApplication::class, 'yudisium_application_id');
    }

    /**
     * @return BelongsTo<YudisiumRequirement, $this>
     */
    public function requirement(): BelongsTo
    {
        return $this->belongsTo(YudisiumRequirement::class, 'yudisium_requirement_id');
    }
}

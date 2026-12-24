<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Student lecture impression record per class session (Kesan Perkuliahan Dari Sisi Mahasiswa).
 */
class LectureClassSessionImpression extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'lecture_class_session_impressions';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'lecture_class_session_id',
        'lecture_class_enrollment_id',
        'impression',
        'submitted_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lecture_class_session_id' => 'integer',
            'lecture_class_enrollment_id' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options.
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
     * Get the owning lecture class session.
     *
     * @return BelongsTo<LectureClassSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(LectureClassSession::class, 'lecture_class_session_id');
    }

    /**
     * Get the owning student enrollment.
     *
     * @return BelongsTo<LectureClassEnrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(LectureClassEnrollment::class, 'lecture_class_enrollment_id');
    }
}

<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Final thesis supervision session (Bimbingan Tugas Akhir) belonging to a FinalThesis.
 */
class FinalThesisSupervision extends Model
{
    use LogsActivity;

    protected $table = 'final_thesis_supervisions';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'supervision_number' => 1,
        'is_approved' => false,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'final_thesis_id',
        'employee_id',
        'stage_name',
        'supervision_number',
        'supervision_date',
        'topic',
        'description',
        'is_approved',
        'approved_at',
        'supporting_links',
        'supporting_attachments',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'final_thesis_id' => 'integer',
            'employee_id' => 'integer',
            'supervision_number' => 'integer',
            'supervision_date' => 'date',
            'is_approved' => 'boolean',
            'approved_at' => 'datetime',
            'supporting_links' => 'array',
            'supporting_attachments' => 'array',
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
     * @return BelongsTo<FinalThesis, $this>
     */
    public function finalThesis(): BelongsTo
    {
        return $this->belongsTo(FinalThesis::class, 'final_thesis_id');
    }

    /**
     * @return BelongsTo<Lecturer, $this>
     */
    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class, 'employee_id')->withoutUnitScope();
    }

    /**
     * Chronological consultation messages for this supervision session.
     *
     * @return HasMany<FinalThesisConsultationMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(FinalThesisConsultationMessage::class, 'final_thesis_supervision_id')
            ->orderBy('sent_at')
            ->orderBy('id');
    }
}

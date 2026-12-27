<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Graduation ceremony participant (Peserta Wisuda) under
 * SIM Akademik Perkuliahan > Data Wisuda > Peserta Wisuda (list-pesertawisuda).
 */
class GraduationParticipant extends Model
{
    use LogsActivity;

    protected $table = 'graduation_participants';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'agrees_to_attend' => false,
        'is_validated' => false,
        'is_present' => false,
        'invitations_count' => 0,
        'extra_invitations_count' => 0,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'graduation_period_id',
        'graduation_group_id',
        'yudisium_application_id',
        'student_id',
        'agrees_to_attend',
        'is_validated',
        'validated_at',
        'validated_by',
        'is_present',
        'invitations_count',
        'extra_invitations_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'graduation_period_id' => 'integer',
            'graduation_group_id' => 'integer',
            'yudisium_application_id' => 'integer',
            'student_id' => 'integer',
            'agrees_to_attend' => 'boolean',
            'is_validated' => 'boolean',
            'validated_at' => 'datetime',
            'validated_by' => 'integer',
            'is_present' => 'boolean',
            'invitations_count' => 'integer',
            'extra_invitations_count' => 'integer',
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
     * @return BelongsTo<GraduationPeriod, $this>
     */
    public function graduationPeriod(): BelongsTo
    {
        return $this->belongsTo(GraduationPeriod::class, 'graduation_period_id');
    }

    /**
     * @return BelongsTo<GraduationGroup, $this>
     */
    public function graduationGroup(): BelongsTo
    {
        return $this->belongsTo(GraduationGroup::class, 'graduation_group_id');
    }

    /**
     * @return BelongsTo<YudisiumApplication, $this>
     */
    public function yudisiumApplication(): BelongsTo
    {
        return $this->belongsTo(YudisiumApplication::class, 'yudisium_application_id');
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function validatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    /**
     * Total invitations allocated (base group invitations + extra invitations).
     */
    public function getTotalInvitationsAttribute(): int
    {
        return (int) $this->invitations_count + (int) $this->extra_invitations_count;
    }
}

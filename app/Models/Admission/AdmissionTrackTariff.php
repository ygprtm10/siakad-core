<?php

namespace App\Models\Admission;

use App\Models\Reference\RefProgramType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Registration form tariff configuration per program type and optional end date.
 */
class AdmissionTrackTariff extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_track_tariffs';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'admission_track_id',
        'ref_program_type_id',
        'program_type',
        'choice_count',
        'amount',
        'end_date',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'choice_count' => 'integer',
            'amount' => 'decimal:2',
            'end_date' => 'date',
        ];
    }

    /**
     * Synchronize legacy program_type string column with relational RefProgramType on save.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $tariff): void {
            if ($tariff->choice_count === null) {
                $tariff->choice_count = 1;
            }

            if ($tariff->ref_program_type_id !== null && ($tariff->isDirty('ref_program_type_id') || blank($tariff->program_type))) {
                $programType = RefProgramType::query()->find($tariff->ref_program_type_id);

                if ($programType !== null) {
                    $tariff->program_type = $programType->name;
                }

                return;
            }

            if ($tariff->ref_program_type_id === null && filled($tariff->program_type)) {
                $matched = RefProgramType::query()
                    ->where('code', $tariff->program_type)
                    ->orWhere('name', $tariff->program_type)
                    ->first();

                if ($matched !== null) {
                    $tariff->ref_program_type_id = $matched->getKey();
                }
            }
        });
    }

    /**
     * Configure activity logging options for registration form tariffs.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('admission')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the parent registration period track.
     *
     * @return BelongsTo<AdmissionTrack, $this>
     */
    public function track(): BelongsTo
    {
        return $this->belongsTo(AdmissionTrack::class, 'admission_track_id');
    }

    /**
     * Get the master program type reference associated with this tariff.
     *
     * @return BelongsTo<RefProgramType, $this>
     */
    public function programType(): BelongsTo
    {
        return $this->belongsTo(RefProgramType::class, 'ref_program_type_id');
    }
}

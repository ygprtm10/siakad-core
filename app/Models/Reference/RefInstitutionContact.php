<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for partner institution supervisors and contact persons
 * shared across Instansi > Pembimbing and Contact Person (list-cp).
 */
class RefInstitutionContact extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_institution_contacts';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'gender' => 'L',
        'is_supervisor' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ref_institution_id',
        'employee_name',
        'front_title',
        'back_title',
        'gender',
        'ref_religion_id',
        'phone',
        'alt_phone',
        'email',
        'address',
        'is_supervisor',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_supervisor' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for institution contacts.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('reference')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the parent partner institution.
     *
     * @return BelongsTo<RefInstitution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(RefInstitution::class, 'ref_institution_id');
    }

    /**
     * Get the contact person's religion reference.
     *
     * @return BelongsTo<Religion, $this>
     */
    public function religion(): BelongsTo
    {
        return $this->belongsTo(Religion::class, 'ref_religion_id');
    }

    /**
     * Build the full formatted display name combining front_title, employee_name, and back_title.
     */
    public function getFullDisplayNameAttribute(): string
    {
        $parts = array_filter([
            filled($this->front_title) ? trim((string) $this->front_title) : null,
            trim((string) $this->employee_name),
        ]);

        $name = implode(' ', $parts);

        if (filled($this->back_title)) {
            $name .= ', '.trim((string) $this->back_title);
        }

        return $name;
    }
}
